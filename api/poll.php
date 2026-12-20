<?php
/**
 * Endpoint ringan untuk pembaruan otomatis (SRS 3.2 Kinerja: perubahan status tampil tanpa reload manual).
 * Mengembalikan "tanda tangan" data; bila berubah, halaman memperbarui dirinya.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!user()) { http_response_code(401); echo '{}'; exit; }
session_write_close();

if (role() === 'pelanggan') {
    $pid = pelanggan_id();
    $sig = q_val("SELECT GROUP_CONCAT(CONCAT_WS(':', p.id_pesanan, p.status_pesanan, COALESCE(p.total_biaya,''), COALESCE(b.status_pembayaran,'')) ORDER BY p.id_pesanan SEPARATOR '|')
                  FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan) WHERE p.id_pelanggan = ?", [$pid]);
    $unread = (int)q_val('SELECT COUNT(*) FROM notifikasi WHERE id_pelanggan = ? AND status_baca = 0', [$pid]);
    $last = q_row('SELECT judul, pesan FROM notifikasi WHERE id_pelanggan = ? ORDER BY id_notifikasi DESC LIMIT 1', [$pid]);
    echo json_encode(['sig' => md5((string)$sig . '#' . $unread), 'unread' => $unread, 'pesan' => $last ? $last['judul'] . ' — ' . $last['pesan'] : '']);
} else {
    $sig = q_val("SELECT CONCAT_WS('|', (SELECT COUNT(*) FROM pesanan), (SELECT COALESCE(MAX(id_pesanan),0) FROM pesanan),
                  (SELECT GROUP_CONCAT(status_pesanan ORDER BY id_pesanan) FROM pesanan),
                  (SELECT GROUP_CONCAT(CONCAT(id_pembayaran, status_pembayaran)) FROM pembayaran),
                  (SELECT GROUP_CONCAT(CONCAT(id_keluhan, status_keluhan)) FROM keluhan))");
    $baru = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'");
    $verif = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'menunggu'");
    echo json_encode(['sig' => md5((string)$sig), 'unread' => $baru + $verif, 'pesan' => "Ada pembaruan data: $baru pesanan baru, $verif pembayaran menunggu verifikasi."]);
}
