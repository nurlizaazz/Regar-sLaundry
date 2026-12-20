<?php
/**
 * Pembuatan akun pelanggan oleh admin (revisi 1).
 * Dipakai di Data Pelanggan dan Tambah Pesanan agar aturannya sama dan tidak terjadi duplikasi.
 */

/** Validasi data pelanggan baru. Mengembalikan daftar pesan error. */
function validasi_pelanggan(string $nama, string $hp, string $email, ?int $kecualiPelanggan = null, ?int $kecualiUser = null, bool $emailWajib = true): array
{
    $err = [];
    if (mb_strlen($nama) < 3) $err[] = 'Nama lengkap minimal 3 karakter.';
    elseif (!preg_match("/^[\\p{L} .'-]+$/u", $nama)) $err[] = 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.';
    if (!hp_valid($hp)) $err[] = 'Nomor HP/WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx (10–13 digit).';
    elseif (hp_terpakai($hp, $kecualiPelanggan, $kecualiUser)) $err[] = 'Nomor HP sudah terdaftar. Gunakan fitur cari untuk memilih pelanggan yang sudah ada.';
    if ($email === '' && $emailWajib) $err[] = 'Email wajib diisi untuk pembuatan akun pelanggan.';
    elseif ($email !== '' && !email_valid($email)) $err[] = 'Format email tidak valid. Contoh: nama@email.com';
    elseif ($email !== '' && email_terpakai($email, $kecualiUser)) $err[] = 'Email sudah terdaftar pada akun lain.';
    return $err;
}

/**
 * Buat akun pelanggan + data pelanggan dengan password sementara.
 * Harus dipanggil di dalam transaksi database.
 * @return array{id_pelanggan:int, id_user:int, password:string}
 */
function buat_akun_pelanggan(string $nama, string $hp, string $email, ?string $alamat, int $idAdmin, ?int $idPelangganLama = null): array
{
    $pass = password_sementara();
    $hp = normal_hp($hp);
    q("INSERT INTO users (nama, email, password_hash, no_hp, alamat, role, created_at, status_akun, wajib_ganti_password, dibuat_oleh)
       VALUES (?,?,?,?,?, 'pelanggan', ?, 'aktif', 1, ?)",
        [$nama, strtolower($email), password_hash($pass, PASSWORD_DEFAULT), $hp, $alamat ?: null, now_str(), $idAdmin]);
    $idUser = (int)db()->lastInsertId();
    if ($idPelangganLama) {
        q('UPDATE pelanggan SET id_user = ?, nama_pelanggan = ?, no_hp = ?, alamat = COALESCE(?, alamat) WHERE id_pelanggan = ?',
            [$idUser, $nama, $hp, $alamat ?: null, $idPelangganLama]);
        $idPel = $idPelangganLama;
    } else {
        q('INSERT INTO pelanggan (id_user, nama_pelanggan, no_hp, alamat, status_aktif, dibuat_at) VALUES (?,?,?,?,1,?)', [$idUser, $nama, $hp, $alamat ?: null, now_str()]);
        $idPel = (int)db()->lastInsertId();
    }
    pastikan_loyalitas($idPel);
    simpan_password_sementara($idUser, $pass);
    return ['id_pelanggan' => $idPel, 'id_user' => $idUser, 'password' => $pass];
}

/* ---------- Password sementara yang bisa dilihat ulang oleh admin ----------
 * Disimpan TERENKRIPSI (AES-256-GCM) hanya selama pelanggan belum mengganti password.
 * Kunci enkripsi: config 'app_key' atau berkas storage/app.key (dibuat otomatis, tidak ikut ke GitHub/zip).
 * Password yang dibuat pelanggan sendiri tetap hanya disimpan sebagai hash dan tidak bisa dilihat siapa pun. */
function kunci_app(): string
{
    $k = (string)app('app_key', '');
    if ($k === '') {
        $f = APP_ROOT . '/storage/app.key';
        if (!is_file($f)) { @file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX); @chmod($f, 0600); }
        $k = trim((string)@file_get_contents($f));
        if ($k === '') throw new RuntimeException('Folder storage tidak dapat ditulis (dibutuhkan untuk kunci enkripsi).');
    }
    return hash('sha256', $k, true);
}

function simpan_password_sementara(int $idUser, string $pass): void
{
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($pass, 'aes-256-gcm', kunci_app(), OPENSSL_RAW_DATA, $iv, $tag);
    q('UPDATE users SET password_sementara_enc = ? WHERE id_user = ?', [base64_encode($iv . $tag . $ct), $idUser]);
}

/** Password sementara yang masih berlaku, atau null (sudah diganti pelanggan / tidak tersedia). */
function baca_password_sementara(int $idUser): ?string
{
    $u = q_row('SELECT wajib_ganti_password, password_sementara_enc FROM users WHERE id_user = ?', [$idUser]);
    if (!$u || (int)$u['wajib_ganti_password'] !== 1 || !$u['password_sementara_enc']) return null;
    $raw = base64_decode($u['password_sementara_enc'], true);
    if ($raw === false || strlen($raw) < 29) return null;
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', kunci_app(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}

/** Teks pesan & tautan WhatsApp untuk info login pelanggan. */
function lengkapi_info_akun(array $a): array
{
    $login = (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '') . url('login.php');
    $a['pesan'] = "Halo {$a['nama']}, akun Regar's Laundry Anda sudah dibuat.\n\nLogin: $login\nEmail: {$a['email']}\nPassword sementara: {$a['password']}\n\nDemi keamanan, Anda akan diminta membuat password baru saat login pertama. Melalui akun ini Anda dapat memantau status pesanan, tagihan, pembayaran, riwayat transaksi, dan voucher.";
    $a['wa'] = 'https://wa.me/62' . substr(normal_hp($a['no_hp']), 1) . '?text=' . rawurlencode($a['pesan']);
    return $a;
}

/** Simpan info akun baru di sesi untuk ditampilkan SEKALI kepada admin (tidak lewat URL). */
function tampilkan_info_akun_sekali(array $akun, string $nama, string $email, string $hp): void
{
    $_SESSION['akun_baru'] = $akun + ['nama' => $nama, 'email' => $email, 'no_hp' => normal_hp($hp), 't' => time()];
}

/** Data akun baru di sesi (sekali pakai) beserta teks pesan & tautan WhatsApp. */
function ambil_info_akun(): ?array
{
    $a = $_SESSION['akun_baru'] ?? null;
    unset($_SESSION['akun_baru']);
    if (!$a || time() - $a['t'] > 600) return null;
    return lengkapi_info_akun($a);
}

/** Kotak info akun + tombol salin & WhatsApp. */
function kotak_info_akun(array $a): string
{
    return '<div class="akun-box text-left">'
        . '<div><span>Email Login</span><b>' . e($a['email']) . '</b></div>'
        . '<div><span>Password Sementara</span><b class="mono akun-pass">' . e($a['password']) . '</b></div>'
        . '<div><span>Ketentuan</span><b style="font-weight:500">Wajib ganti password saat login pertama</b></div></div>'
        . '<textarea id="info-akun" class="hidden">' . e($a['pesan']) . '</textarea>'
        . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px">'
        . '<button type="button" class="btn btn-light" data-copy-from="#info-akun">' . icon('copy', 16) . ' Salin Info Akun</button>'
        . '<a class="btn btn-success" target="_blank" rel="noopener" href="' . e($a['wa']) . '">' . icon('message', 16) . ' Kirim via WhatsApp</a></div>';
}

/** Modal info akun baru (password sementara) — hanya muncul sekali setelah akun dibuat/direset. */
function modal_info_akun(string $close): string
{
    $a = ambil_info_akun();
    if (!$a) return '';
    return '<div class="modal open"><div class="modal-box sm"><div class="modal-body text-center" style="padding-top:28px">' . burst('check')
        . '<h3 style="font-size:20px;color:var(--ink);margin:14px 0 6px">Akun Pelanggan Siap Digunakan</h3>'
        . '<p class="muted" style="margin-bottom:16px">Berikan informasi login berikut kepada <b>' . e($a['nama']) . '</b>. Password ini juga bisa dilihat lagi di <b>Detail Pelanggan</b> selama pelanggan belum menggantinya.</p>'
        . kotak_info_akun($a) . '</div><div class="modal-foot"><a class="btn btn-primary btn-block btn-lg" href="' . e($close) . '">Selesai</a></div></div></div>';
}
