<?php
/**
 * Bootstrap: memuat konfigurasi, sesi, koneksi database, dan helper.
 * Setiap halaman cukup memanggil: require_once __DIR__ . '/../includes/bootstrap.php';
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['APP'] = require APP_ROOT . '/config/app.php';
// Pengaturan rahasia/lokal (API key, token WA) di config/lokal.php — tidak ikut diunggah ke GitHub.
if (is_file(APP_ROOT . '/config/lokal.php')) $GLOBALS['APP'] = array_replace($GLOBALS['APP'], (array)require APP_ROOT . '/config/lokal.php');
date_default_timezone_set($GLOBALS['APP']['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Tampilkan error dengan jelas (memudahkan pelaporan masalah) ---------- */
set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    if (!headers_sent()) http_response_code(500);
    $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    $loc = htmlspecialchars(str_replace(APP_ROOT, '', $e->getFile()) . ':' . $e->getLine(), ENT_QUOTES, 'UTF-8');
    echo '<div style="font-family:system-ui,sans-serif;max-width:720px;margin:40px auto;padding:20px 24px;border:1px solid #FECACA;background:#FEF2F2;border-radius:14px;color:#7F1D1D">'
       . '<b style="font-size:16px">Terjadi kesalahan pada sistem</b><p style="margin:8px 0">' . $msg . '</p>'
       . '<small>Lokasi: ' . $loc . '</small><p style="margin:12px 0 0;font-size:13px">Kirim screenshot pesan ini ke pengembang. <a href="javascript:history.back()">Kembali</a></p></div>';
});

/* ---------- Base URL ---------- */
if (!defined('BASE_URL')) {
    $base = $GLOBALS['APP']['base_url'];
    if ($base === '' && PHP_SAPI !== 'cli') {
        // Ambil dari alamat skrip yang sedang dibuka: /regar-laundry/admin/x.php
        // dikurangi bagian dalam aplikasi (admin/x.php) = /regar-laundry
        $script  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $file    = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
        if ($file !== '' && stripos($file, $appRoot . '/') === 0) {
            $rel = substr($file, strlen($appRoot));            // /admin/x.php
            if (strcasecmp(substr($script, -strlen($rel)), $rel) === 0) {
                $base = substr($script, 0, strlen($script) - strlen($rel));
            }
        }
        if ($base === '') {
            $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
            $ar = realpath(APP_ROOT);
            if ($docRoot && $ar && stripos($ar, $docRoot) === 0) {
                $base = str_replace('\\', '/', substr($ar, strlen($docRoot)));
            }
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}

/* ---------- Database ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require APP_ROOT . '/config/database.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['dbname']};charset={$c['charset']}";
        try {
            $pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h3 style="font-family:sans-serif">Koneksi database gagal.</h3><p style="font-family:sans-serif">Periksa config/database.php dan pastikan database <b>regar_laundry</b> sudah diimpor.<br><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function q_row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function q_val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

require APP_ROOT . '/includes/routes.php';
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/bisnis.php';
require APP_ROOT . '/includes/icons.php';
require APP_ROOT . '/includes/layout.php';
require APP_ROOT . '/includes/tracker.php';
require APP_ROOT . '/includes/ui.php';
require_once APP_ROOT . '/includes/qris.php';
require APP_ROOT . '/includes/notif.php';
require APP_ROOT . '/includes/geo.php';
require APP_ROOT . '/includes/migrasi.php';
pastikan_skema();

/* ---------- Routing: file halaman tidak boleh dibuka langsung (revisi 17) ---------- */
if (PHP_SAPI !== 'cli' && !defined('VIA_ROUTER')) {
    $relFile = ltrim(str_replace('\\', '/', substr((string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''), strlen((string)realpath(APP_ROOT)))), '/');
    $rute = rute_dari_file($relFile);
    if ($rute !== null && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $q = $_GET; unset($q['page']);
        header('Location: ' . BASE_URL . '/index.php?' . bangun_query(['page' => $rute] + $q), true, 301);
        exit;
    }
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}
