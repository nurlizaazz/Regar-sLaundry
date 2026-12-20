<?php
/**
 * Endpoint pembayaran otomatis — Dynamic QRIS & Virtual Account (JSON) — hanya pemilik pesanan (pelanggan) atau admin.
 *   POST aksi=buat&id=ID&jenis=qris|va&bank=bca|bni|bri|mandiri → buat / ambil pembayaran aktif
 *   GET  aksi=status&id=ID        → status terkini (dipanggil berkala oleh halaman pembayaran)
 *   POST aksi=simulasi&id=ID&hasil=berhasil|gagal|kedaluwarsa → hanya development tanpa Server Key (demo/pengujian)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/includes/qris.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jawab(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d); exit; }
if (!user()) jawab(['ok' => false, 'pesan' => 'Silakan login.'], 401);

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$aksi = (string)($_POST['aksi'] ?? $_GET['aksi'] ?? 'status');
$pemilik = (int)q_val('SELECT id_pelanggan FROM pesanan WHERE id_pesanan = ?', [$id]);
if (!$pemilik || (role() === 'pelanggan' && $pemilik !== pelanggan_id()) || role() === 'owner' && $aksi !== 'status') jawab(['ok' => false, 'pesan' => 'Tagihan tidak ditemukan.'], 404);

$data = function (?array $b): array {
    if (!$b) return ['ok' => true, 'ada' => false];
    [$label, $warna] = label_status_gateway($b['status_gateway']);
    return ['ok' => true, 'ada' => true, 'mode' => $b['gateway'], 'lingkungan' => $b['lingkungan'], 'order_id' => $b['gateway_order_id'], 'transaksi_id' => $b['gateway_transaksi_id'],

            'nominal' => (int)$b['jumlah_bayar'],
            'nominal_teks' => rupiah($b['jumlah_bayar']),
            'qr' => $b['status_gateway'] === 'menunggu' ? $b['qris_string'] : null,
            'qr_url' => $b['status_gateway'] === 'menunggu' ? ($b['qris_url'] ?? null) : null,

        'jenis' => $b['metode_pembayaran'] === 'qris' ? 'qris' : 'va', 'bank' => $b['va_bank'], 'bank_label' => VA_BANK[$b['va_bank'] ?? ''] ?? null,
        'va' => $b['status_gateway'] === 'menunggu' ? $b['va_number'] : null, 'biller' => $b['va_biller'], 'nama' => label_bayar_otomatis($b),
        'status' => $b['status_gateway'], 'label' => $label, 'warna' => $warna, 'lunas' => $b['status_pembayaran'] === 'terverifikasi',
        'kedaluwarsa' => $b['kedaluwarsa_at'] ? strtotime($b['kedaluwarsa_at']) : null, 'sekarang' => time(),
        'menunggu_konfirmasi' => (bool)($b['menunggu_konfirmasi'] ?? false), 'uji' => (bool)$b['uji']];
};

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_token'] ?? ''))) jawab(['ok' => false, 'pesan' => 'Sesi kedaluwarsa, muat ulang halaman.'], 419);
        if ($aksi === 'buat') jawab($data(qris_buat($id, (string)($_POST['jenis'] ?? 'qris'), ($_POST['bank'] ?? null) ?: null)));
        if ($aksi === 'batal') jawab($data(qris_batal($id)) + ['dibatalkan' => true]);
        if ($aksi === 'simulasi') {
            // Simulasi HANYA di development tanpa Server Key, dan hanya untuk transaksi simulasi.
            if (app_env() === 'production' || qris_mode() !== 'simulasi') jawab(['ok' => false, 'pesan' => 'Simulasi pembayaran tidak tersedia di website ini.'], 403);
            jawab(dengan_kunci_bayar($id, function () use ($id, $data) {
                $b = qris_data($id);
                if (!$b || $b['status_gateway'] !== 'menunggu' || $b['gateway'] !== 'simulasi') jawab(['ok' => false, 'pesan' => 'Tidak ada pembayaran simulasi yang menunggu.'], 409);
                $hasil = ['gagal' => 'gagal', 'kedaluwarsa' => 'kedaluwarsa'][$_POST['hasil'] ?? ''] ?? 'berhasil';
                log_gateway($b['gateway_order_id'], 'simulasi-' . $hasil, ['oleh' => user_id()], 'simulasi', 'tombol simulasi');
                qris_terapkan_status($b['gateway_order_id'], $hasil, $b['gateway_transaksi_id'], (int)$b['jumlah_bayar'], 'simulasi');
                return $data(qris_data($id));
            }));
        }
        jawab(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
    }
    jawab($data(qris_sinkron($id)));
} catch (RuntimeException $e) {
    jawab(['ok' => false, 'pesan' => $e->getMessage()], 422);
}
