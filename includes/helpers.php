<?php
/** Helper umum: escape, URL, format, flash, CSRF, upload. */

function app(string $key, $default = null) { return $GLOBALS['APP'][$key] ?? $default; }
/** Lingkungan aplikasi: 'production' (website sungguhan) atau 'development' (lokal/demo). */
function app_env(): string { return app('app_env', 'development') === 'production' ? 'production' : 'development'; }

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    [$file, $qs] = array_pad(explode('?', $path, 2), 2, '');
    if ($file === '' || str_ends_with($file, '.php')) {
        $r = rute_dari_file($file);
        if ($r !== null) {
            parse_str($qs, $q);
            unset($q['page']);
            $s = bangun_query(['page' => $r] + $q);
            return BASE_URL . '/index.php?' . $s;
        }
    }
    return BASE_URL . '/' . $path;
}
/** URL aset. File CSS/JS/font diberi ?v=<waktu ubah> agar browser selalu memuat versi terbaru (tidak memakai cache lama). */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $u = url('assets/' . $path);
    if (preg_match('/\.(css|js|woff2|svg|png|ico)$/', $path) && is_file($f = APP_ROOT . '/assets/' . $path)) $u .= '?v=' . filemtime($f);
    return $u;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function input(string $k, $default = '') { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $default; }
function get(string $k, $default = '') { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $default; }

/* ---------- Waktu (disimpan sebagai teks 'Y-m-d H:i:s' zona lokal) ---------- */
function now_str(): string { return date('Y-m-d H:i:s'); }
function ts(?string $s): ?int
{
    if (!$s) return null;
    $t = strtotime($s);
    return $t === false ? null : $t;
}
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
function tgl(?string $s, bool $jam = true, bool $pendek = true): string
{
    $t = ts($s);
    if (!$t) return '-';
    $b = $pendek ? BULAN_PENDEK : BULAN_ID;
    $out = date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $jam ? $out . ', ' . date('H:i', $t) : $out;
}
function jam(?string $s): string { $t = ts($s); return $t ? date('H:i', $t) . ' WIB' : '-'; }
function waktu_lalu(?string $s): string
{
    $t = ts($s);
    if (!$t) return '-';
    $d = time() - $t;
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 86400 * 7) return floor($d / 86400) . ' hari lalu';
    return tgl($s, false);
}

function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function kg($n): string
{
    if ($n === null || $n === '') return '-';
    return rtrim(rtrim(number_format((float)$n, 2, ',', '.'), '0'), ',') . ' kg';
}
function inisial(?string $nama): string
{ $nama ??= '';
    $parts = preg_split('/\s+/', trim($nama)) ?: [''];
    $i = mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : mb_substr($parts[0], 1, 1));
    return mb_strtoupper($i);
}
function nama_depan(?string $nama): string
{ $nama ??= '';
    $p = preg_split('/\s+/', trim($nama));
    return isset($p[1]) ? $p[0] . ' ' . $p[1] : ($p[0] ?? $nama);
}

/* ---------- Flash message ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- Old input (untuk form gagal validasi) ---------- */
function keep_old(): void { $_SESSION['old'] = $_POST; }
function old(string $k, $default = '') { return $_SESSION['old'][$k] ?? $default; }
function clear_old(): void { unset($_SESSION['old']); }

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_token" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_token'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
    }
}

/* ---------- Upload bukti ---------- */
function simpan_upload(string $field, string $subdir): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gagal (kode ' . $f['error'] . ').');
    if ($f['size'] > app('maks_upload_mb') * 1024 * 1024) throw new RuntimeException('Ukuran file maksimal ' . app('maks_upload_mb') . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Format file harus JPG, PNG, WEBP, atau PDF.');
    $dir = APP_ROOT . '/uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nama = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) throw new RuntimeException('File tidak dapat disimpan.');
    return 'uploads/' . $subdir . '/' . $nama;
}

/* ---------- Paginasi sederhana ---------- */
function paginate(int $total, int $perPage = 10): array
{
    $page = max(1, (int)get('hal', '1'));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}
function page_link(int $p): string
{
    $q = $_GET; $q['hal'] = $p;
    return '?' . bangun_query($q);
}
function render_pagination(array $pg, string $label = 'data'): string
{
    $from = $pg['total'] ? $pg['offset'] + 1 : 0;
    $to = min($pg['offset'] + $pg['per'], $pg['total']);
    $h = '<div class="pagination"><span class="muted">Menampilkan <b>' . $from . '–' . $to . '</b> dari <b>' . $pg['total'] . '</b> ' . e($label) . '</span><div class="pages">';
    $h .= $pg['page'] > 1 ? '<a class="pg" href="' . e(page_link($pg['page'] - 1)) . '">Sebelumnya</a>' : '<span class="pg disabled">Sebelumnya</span>';
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) {
        $h .= '<a class="pg' . ($i === $pg['page'] ? ' active' : '') . '" href="' . e(page_link($i)) . '">' . $i . '</a>';
    }
    $h .= $pg['page'] < $pg['pages'] ? '<a class="pg" href="' . e(page_link($pg['page'] + 1)) . '">Berikutnya</a>' : '<span class="pg disabled">Berikutnya</span>';
    return $h . '</div></div>';
}

function selected($a, $b): string { return (string)$a === (string)$b ? 'selected' : ''; }
function checked($a, $b): string { return (string)$a === (string)$b ? 'checked' : ''; }
