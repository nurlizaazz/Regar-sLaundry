<?php
/**
 * Webhook "Payment Notification" dari Midtrans (QRIS & Virtual Account).
 * Atur di dashboard Midtrans: Settings > Configuration > Payment Notification URL:
 *   https://DOMAIN-ANDA/regar-laundry/index.php?page=api-qris-notifikasi
 *
 * Lapisan validasi:
 *  1. Hanya POST JSON, ukuran wajar, mode Midtrans aktif.
 *  2. Format order_id, status_code, gross_amount, transaction_status.
 *  3. signature_key = SHA512(order_id + status_code + gross_amount + Signature Secret Key / Server Key).
 *  4. order_id harus milik percobaan pembayaran Midtrans di database.
 *  5. Status DIVERIFIKASI ULANG ke API Midtrans (isi notifikasi tidak dipercaya mentah-mentah):
 *     order_id, nominal, mata uang, transaction_id, jenis pembayaran & bank harus cocok.
 *  6. Perpindahan status mengikuti aturan & idempoten (notifikasi berulang tidak mencatat ganda).
 * Semua notifikasi dicatat di tabel log_gateway beserta hasilnya.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/includes/qris.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

function balas(int $code, array $d): never { http_response_code($code); echo json_encode($d); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') balas(405, ['ok' => false, 'pesan' => 'Metode tidak diizinkan']);
if (qris_mode() !== 'midtrans') balas(503, ['ok' => false, 'pesan' => 'Payment gateway tidak aktif']);
$raw = (string)file_get_contents('php://input', false, null, 0, 65536);
$n = json_decode($raw, true);
if (!is_array($n)) { log_gateway(null, null, $raw, 'ditolak', 'webhook: bukan JSON'); balas(400, ['ok' => false]); }

$orderId = (string)($n['order_id'] ?? '');
$statusCode = (string)($n['status_code'] ?? '');
$gross = (string)($n['gross_amount'] ?? '');
$ts = (string)($n['transaction_status'] ?? '');
$formatSalah = match (true) {
    !preg_match('/^RL-\d{1,10}-\d{12}-[0-9A-F]{4}$/', $orderId) => 'format order_id',
    !preg_match('/^\d{3}$/', $statusCode) => 'format status_code',
    midtrans_nominal($gross) === null => 'format gross_amount',
    !preg_match('/^[a-z_]{3,30}$/', $ts) => 'format transaction_status',
    !is_string($n['signature_key'] ?? null) || !preg_match('/^[0-9a-f]{128}$/', $n['signature_key']) => 'format signature_key',
    default => null,
};
if ($formatSalah) { log_gateway(mb_substr($orderId, 0, 80), $ts, $raw, 'ditolak', 'webhook: ' . $formatSalah); balas(400, ['ok' => false]); }


// signature_key = SHA512(order_id + status_code + gross_amount + kunci rahasia).
// Dokumentasi Midtrans terbaru menyebutnya "Signature Secret Key"; akun lama memakai Server Key.
// Keduanya rahasia, jadi tanda tangan diterima bila cocok dengan salah satu yang diisi di konfigurasi.
$kunciTtd = array_values(array_unique(array_filter([(string)app('midtrans_signature_key'), (string)app('midtrans_server_key')], fn($k) => trim($k) !== '')));
$ttdCocok = false;
foreach ($kunciTtd as $k) if (hash_equals(hash('sha512', $orderId . $statusCode . $gross . $k), $n['signature_key'])) { $ttdCocok = true; break; }

if (!$ttdCocok) { log_gateway($orderId, $ts, $raw, 'ditolak', 'webhook: signature tidak valid'); balas(403, ['ok' => false, 'pesan' => 'signature tidak valid']); }

$c = percobaan_by_order($orderId);
if (!$c || $c['gateway'] !== 'midtrans') { log_gateway($orderId, $ts, $raw, 'ditolak', 'webhook: order tidak dikenal'); balas(404, ['ok' => false, 'pesan' => 'order tidak dikenal']); }
// Nominal di notifikasi pun harus sama dengan nominal tagihan.
if (midtrans_nominal($gross) !== (int)$c['nominal']) {
    q('UPDATE percobaan_pembayaran SET perlu_tinjau = 1, alasan = ? WHERE id_percobaan = ?', ['Notifikasi dengan nominal berbeda: ' . $gross, $c['id_percobaan']]);
    log_gateway($orderId, $ts, $raw, 'ditolak', 'webhook: nominal tidak sama dengan tagihan');
    balas(200, ['ok' => false, 'pesan' => 'nominal tidak cocok, dicatat untuk ditinjau']);
}
log_gateway($orderId, $ts, $raw, 'diterima', 'webhook');

try {
    // Verifikasi ulang & terapkan — dengan kunci per pesanan agar tidak bentrok dengan pembatalan/pembuatan.
    $hasil = dengan_kunci_bayar((int)$c['id_pesanan'], fn() => qris_cek_midtrans($orderId, 'webhook', true));
    if ($hasil === null) balas(200, ['ok' => false, 'pesan' => 'status belum dapat dipastikan, dicatat']);
    balas(200, ['ok' => true, 'status' => $hasil]);
} catch (Throwable $e) {
    error_log('Webhook Midtrans: ' . $e->getMessage());
    log_gateway($orderId, $ts, ['error' => $e->getMessage()], 'error', 'webhook');
    balas(500, ['ok' => false]);   // Midtrans akan mengirim ulang
}
