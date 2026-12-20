<?php
/** Autentikasi & otorisasi per peran (owner, admin, pelanggan). */

function user(): ?array { return $_SESSION['user'] ?? null; }
function user_id(): ?int { return isset($_SESSION['user']) ? (int)$_SESSION['user']['id_user'] : null; }
function role(): ?string { return $_SESSION['user']['role'] ?? null; }

/** id_pelanggan milik user yang sedang login (khusus role pelanggan). */
function pelanggan_id(): ?int { return isset($_SESSION['user']['id_pelanggan']) ? (int)$_SESSION['user']['id_pelanggan'] : null; }

function home_for(string $role): string
{
    return ['owner' => 'owner/dashboard.php', 'admin' => 'admin/dashboard.php', 'pelanggan' => 'pelanggan/dashboard.php'][$role] ?? 'beranda.php';
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $data = ['id_user' => (int)$u['id_user'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
    if ($u['role'] === 'pelanggan') {
        $pid = q_val('SELECT id_pelanggan FROM pelanggan WHERE id_user = ?', [$u['id_user']]);
        if (!$pid) {
            // Akun pelanggan lama tanpa baris pelanggan: buatkan otomatis.
            q('INSERT INTO pelanggan (id_user, nama_pelanggan, no_hp, alamat) VALUES (?,?,?,?)',
                [$u['id_user'], $u['nama'], $u['no_hp'] ?? '-', $u['alamat'] ?? null]);
            $pid = (int)db()->lastInsertId();
        }
        $data['id_pelanggan'] = (int)$pid;
        pastikan_loyalitas((int)$pid);
    }
    $_SESSION['user'] = $data;
}

function require_login(?string $role = null): void
{
    if (!user()) {
        flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }
    cek_sesi_akun();
    if ($role !== null && role() !== $role) {
        http_response_code(403);
        redirect(home_for(role()));
    }
}

/**
 * Verifikasi password. Mendukung hash bcrypt PHP (password_hash).
 * Hash lama berformat "salt:hash" (dari versi aplikasi sebelumnya) dicoba
 * dengan PBKDF2-SHA512 / SHA-512 bergaram; jika cocok, hash langsung diperbarui ke bcrypt.
 */
function verifikasi_password(string $plain, string $hash, int $idUser): bool
{
    if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon')) {
        return password_verify($plain, $hash);
    }
    if (preg_match('/^([0-9a-f]{32}):([0-9a-f]{128})$/i', $hash, $m)) {
        $salt = $m[1]; $target = strtolower($m[2]);
        $kandidat = [hash('sha512', $salt . $plain), hash('sha512', $plain . $salt)];
        foreach ([1000, 10000, 100000, 210000] as $it) {
            $kandidat[] = hash_pbkdf2('sha512', $plain, $salt, $it, 128);
        }
        foreach ($kandidat as $k) {
            if (hash_equals($target, $k)) {
                q('UPDATE users SET password_hash = ? WHERE id_user = ?', [password_hash($plain, PASSWORD_DEFAULT), $idUser]);
                return true;
            }
        }
    }
    return false;
}

/**
 * Cek ulang akun di setiap permintaan: akun nonaktif langsung dikeluarkan,
 * akun dengan password sementara diarahkan ke halaman ganti password (revisi 1, 9).
 */
function cek_sesi_akun(): void
{
    static $sudah = false;
    if ($sudah || !user()) return;
    $sudah = true;
    $u = q_row('SELECT status_akun, wajib_ganti_password, role FROM users WHERE id_user = ?', [user_id()]);
    if (!$u || $u['status_akun'] !== 'aktif' || $u['role'] !== role()) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('danger', 'Akun Anda telah dinonaktifkan. Hubungi admin Regar\'s Laundry untuk informasi lebih lanjut.');
        redirect('login.php');
    }
    $rute = defined('RUTE_AKTIF') ? RUTE_AKTIF : ($_GET['page'] ?? '');
    if ((int)$u['wajib_ganti_password'] === 1 && !in_array($rute, ['ganti-password', 'logout'], true)) {
        if (str_starts_with((string)$rute, 'api-')) { http_response_code(403); exit('{"ok":false}'); }
        redirect('ganti_password.php');
    }
}

/** Password sementara yang aman & mudah dibacakan (tanpa huruf mirip: 0/O, 1/l/I). */
function password_sementara(): string
{
    $huruf = 'ABCDEFGHJKMNPQRSTUVWXYZ'; $kecil = 'abcdefghjkmnpqrstuvwxyz'; $angka = '23456789';
    $p = '';
    for ($i = 0; $i < 3; $i++) $p .= $huruf[random_int(0, strlen($huruf) - 1)];
    for ($i = 0; $i < 3; $i++) $p .= $kecil[random_int(0, strlen($kecil) - 1)];
    for ($i = 0; $i < 4; $i++) $p .= $angka[random_int(0, strlen($angka) - 1)];
    return substr($p, 0, 3) . '-' . substr($p, 3, 3) . substr($p, 6);   // contoh: KPR-mtx4827
}

/** Normalisasi nomor HP ke format 08xxxxxxxxxx untuk pengecekan duplikasi. */
function normal_hp(?string $hp): string
{
    $d = preg_replace('/\D+/', '', (string)$hp);
    if (str_starts_with($d, '62')) $d = '0' . substr($d, 2);
    elseif ($d !== '' && $d[0] === '8') $d = '0' . $d;
    return $d;
}
function hp_valid(string $hp): bool { return (bool)preg_match('/^08[1-9][0-9]{7,11}$/', normal_hp($hp)); }
function email_valid(string $email): bool { return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 160; }

/** Cari pelanggan/akun lain yang memakai nomor HP yang sama (abaikan id tertentu). */
function hp_terpakai(string $hp, ?int $kecualiPelanggan = null, ?int $kecualiUser = null): bool
{
    $n = normal_hp($hp);
    if ($n === '') return false;
    foreach (q_all('SELECT id_pelanggan, id_user, no_hp FROM pelanggan') as $r) {
        if ($kecualiPelanggan && (int)$r['id_pelanggan'] === $kecualiPelanggan) continue;
        if (normal_hp($r['no_hp']) === $n) return true;
    }
    foreach (q_all("SELECT id_user, no_hp FROM users WHERE no_hp IS NOT NULL AND no_hp <> ''") as $r) {
        if ($kecualiUser && (int)$r['id_user'] === $kecualiUser) continue;
        if (normal_hp($r['no_hp']) === $n) return true;
    }
    return false;
}
function email_terpakai(string $email, ?int $kecualiUser = null): bool
{
    return (bool)q_val('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND id_user <> ?', [trim($email), $kecualiUser ?? 0]);
}

/** Password minimal 8 karakter, mengandung huruf dan angka. */
function password_kuat(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }
