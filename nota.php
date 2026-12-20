<?php
/**
 * Nota Pesanan (PDF asli, A4). ?id=ID_PESANAN
 * Pelanggan hanya boleh mengunduh nota miliknya sendiri; admin & owner semua pesanan.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/nota.php';
require_login();

$id = (int)get('id');
$p = $id ? q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]) : null;
if (!$p || (role() === 'pelanggan' && (int)$p['id_pelanggan'] !== pelanggan_id())) {
    http_response_code(404);
    exit('Nota tidak ditemukan.');
}
nota_pdf($p);
