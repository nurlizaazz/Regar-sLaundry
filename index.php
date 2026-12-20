<?php
/**
 * Router utama (revisi 17). Semua halaman dibuka lewat index.php?page=<rute>.
 * Hanya rute pada includes/routes.php yang dapat diakses, sesuai hak akses masing-masing.
 */
define('VIA_ROUTER', true);
require_once __DIR__ . '/includes/bootstrap.php';

$halaman = (string)($_GET['page'] ?? 'beranda');
$rute = ROUTES[$halaman] ?? null;

if ($rute === null || !is_file(APP_ROOT . '/' . $rute[0])) {
    http_response_code(404);
    $halaman = '404';
    require APP_ROOT . '/halaman_404.php';
    exit;
}

// Hak akses dicek di router (dan juga di masing-masing halaman).
if ($rute[1] === 'login') require_login();
elseif ($rute[1] !== null) require_login($rute[1]);

define('RUTE_AKTIF', $halaman);
ob_start(fn(string $html) => sisipkan_rute($html, $halaman));
require APP_ROOT . '/' . $rute[0];
