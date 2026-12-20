<?php
/** Tandai semua notifikasi sudah dibaca, lalu kembali ke halaman sebelumnya. */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
if (is_post()) {
    csrf_check();
    if (role() === 'pelanggan') {
        q('UPDATE notifikasi SET status_baca = 1 WHERE id_pelanggan = ?', [pelanggan_id()]);
    } else {
        setcookie(notif_seen_key(), (string)time(), ['expires' => time() + 86400 * 365, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }
}
$back = $_SERVER['HTTP_REFERER'] ?? '';
$host = parse_url($back, PHP_URL_HOST);
if ($back && (!$host || $host === ($_SERVER['HTTP_HOST'] ?? '') || $host === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
    header('Location: ' . $back);
    exit;
}
redirect(home_for(role()));
