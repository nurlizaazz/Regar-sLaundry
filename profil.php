<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = user_id();
$u = q_row('SELECT * FROM users WHERE id_user = ?', [$uid]);
$pel = role() === 'pelanggan' ? q_row('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [pelanggan_id()]) : null;

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    $err = [];

    if ($aksi === 'profil') {
        $nama = input('nama'); $email = strtolower(input('email')); $hp = input('no_hp'); $alamat = input('alamat');
        if (mb_strlen($nama) < 3) $err[] = 'Nama minimal 3 karakter.';
        if (!email_valid($email)) $err[] = 'Format email tidak valid.';
        elseif (email_terpakai($email, $uid)) $err[] = 'Email sudah dipakai akun lain.';
        if ($hp !== '' && !hp_valid($hp)) $err[] = 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx (10–13 digit).';
        elseif ($hp !== '' && hp_terpakai($hp, $pel ? (int)$pel['id_pelanggan'] : null, $uid)) $err[] = 'Nomor HP sudah dipakai pelanggan/akun lain.';
        if ($hp !== '') $hp = normal_hp($hp);
        if (role() === 'pelanggan' && $hp === '') $err[] = 'Nomor HP wajib diisi untuk pelanggan.';
        if (!$err) {
            db()->beginTransaction();
            q('UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ? WHERE id_user = ?', [$nama, $email, $hp ?: null, $alamat ?: null, $uid]);
            if ($pel) q('UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?', [$nama, $hp, $alamat ?: null, $pel['id_pelanggan']]);
            db()->commit();
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['user']['email'] = $email;
            flash('success', 'Profil berhasil diperbarui.');
        }
    } elseif ($aksi === 'password') {
        $lama = (string)input('password_lama'); $baru = (string)input('password_baru'); $ulang = (string)input('password_ulang');
        if (!verifikasi_password($lama, $u['password_hash'], $uid)) $err[] = 'Password saat ini salah.';
        if (!password_kuat($baru)) $err[] = 'Password baru minimal 8 karakter dan memuat huruf serta angka.';
        elseif (password_verify($baru, $u['password_hash'])) $err[] = 'Password baru tidak boleh sama dengan password lama.';
        if ($baru !== $ulang) $err[] = 'Konfirmasi password baru tidak sama.';
        if (!$err) {
            q('UPDATE users SET password_hash = ? WHERE id_user = ?', [password_hash($baru, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password berhasil diganti.');
        }
    }
    if ($err) { keep_old(); foreach ($err as $m) flash('danger', $m); }
    redirect('profil.php' . ($aksi === 'password' ? '#keamanan' : ''));
}

$nama = $pel['nama_pelanggan'] ?? $u['nama'];
$hp = $pel['no_hp'] ?? $u['no_hp'];
$alamat = $pel['alamat'] ?? $u['alamat'];
$roleLabel = ['pelanggan' => 'Pelanggan', 'admin' => 'Admin Kasir', 'owner' => 'Owner'][role()];

// Ringkasan aktivitas per peran
if ($pel) {
    $pid = (int)$pel['id_pelanggan'];
    $ring = [
        ['Total Pesanan', (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan <> 'Dibatalkan'", [$pid]), 'basket', 'pink'],
        ['Stempel Loyalitas', (int)q_val('SELECT total_pencucian FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [$pid]) . ' / ' . app('target_stempel'), 'star', 'amber'],
        ['Voucher Tersedia', (int)q_val("SELECT COUNT(*) FROM voucher WHERE id_pelanggan = ? AND status_voucher = 'tersedia'", [$pid]), 'ticket', 'green'],
        ['Total Belanja', rupiah(q_val("SELECT COALESCE(SUM(b.jumlah_bayar),0) FROM pembayaran b JOIN pesanan p USING (id_pesanan) WHERE p.id_pelanggan = ? AND b.status_pembayaran = 'terverifikasi'", [$pid])), 'wallet', 'blue'],
    ];
} elseif (role() === 'admin') {
    $ring = [
        ['Pesanan Ditangani', (int)q_val('SELECT COUNT(*) FROM pesanan WHERE id_admin = ?', [$uid]), 'clipboard', 'pink'],
        ['Ditangani Hari Ini', (int)q_val('SELECT COUNT(*) FROM pesanan WHERE id_admin = ? AND LEFT(tanggal_pesan,10) = ?', [$uid, date('Y-m-d')]), 'clock', 'blue'],
    ];
} else {
    $ring = [
        ['Total Pelanggan', (int)q_val('SELECT COUNT(*) FROM pelanggan'), 'users', 'pink'],
        ['Total Pendapatan', rupiah(q_val("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran = 'terverifikasi'")), 'wallet', 'green'],
    ];
}

app_start('Profil Saya', 'profil');
page_head('Profil Saya', 'Kelola informasi akun, kontak, dan keamanan login Anda.'); ?>

<section class="profile-hero welcome" style="display:flex">
  <span class="avatar xl"><?= e(inisial($nama)) ?></span>
  <div class="ph-info">
    <h2><?= e($nama) ?></h2>
    <div class="flex wrap gap-sm"><span class="badge badge-pink"><?= e(strtoupper($roleLabel)) ?></span><?php if ($pel): ?><span class="badge badge-navy">ID #PL-<?= str_pad((string)$pel['id_pelanggan'], 4, '0', STR_PAD_LEFT) ?></span><?php endif; ?></div>
    <p class="mt-1 mb-0"><?= icon('message', 14) ?> <?= e($u['email']) ?> &nbsp;·&nbsp; <?= icon('phone', 14) ?> <?= e($hp ?: '-') ?> &nbsp;·&nbsp; <?= icon('calendar', 14) ?> Bergabung <?= e(tgl($u['created_at'], false, false)) ?></p>
  </div>
</section>

<div class="kpi-row <?= count($ring) === 2 ? 'two' : '' ?>">
  <?php foreach ($ring as [$l, $v, $ic, $tone]) echo kpi($l, e((string)$v), '', $ic, $tone); ?>
</div>

<div class="grid g-main">
  <section class="card">
    <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('user') ?></span><div><h3>Informasi Pribadi</h3><p>Data ini dipakai untuk nota, notifikasi, dan antar-jemput kurir.</p></div></div></div>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
      <div class="form-grid">
        <div class="form-group"><label>Nama Lengkap <span class="req">*</span></label><input type="text" name="nama" data-rule="nama" value="<?= e(old('nama', $nama)) ?>" required minlength="3"></div>
        <div class="form-group"><label>Nomor HP / WhatsApp <?= $pel ? '<span class="req">*</span>' : '' ?></label><input type="tel" name="no_hp" value="<?= e(old('no_hp', $hp)) ?>" <?= $pel ? 'required' : '' ?> placeholder="08xx-xxxx-xxxx"></div>
      </div>
      <div class="form-group"><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= e(old('email', $u['email'])) ?>" required><div class="form-hint">Email digunakan untuk login.</div></div>
      <div class="form-group"><label>Alamat</label><textarea name="alamat" rows="3" placeholder="Alamat lengkap untuk antar-jemput"><?= e(old('alamat', $alamat)) ?></textarea>
        <?php if ($pel): ?><div class="form-hint">Alamat ini otomatis terisi saat memilih antar-jemput (radius maks. <?= e((string)app('radius_maks_km')) ?> km).</div><?php endif; ?></div>
      <div class="flex" style="justify-content:flex-end"><button class="btn btn-primary"><?= icon('check') ?> Simpan Perubahan</button></div>
    </form>
  </section>

  <section class="card" id="keamanan">
    <div class="card-head"><div class="card-title"><span class="card-ic tone-navy"><?= icon('shield') ?></span><div><h3>Keamanan Akun</h3><p>Ganti password secara berkala.</p></div></div></div>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
      <div class="form-group"><label>Password Saat Ini</label><input type="password" name="password_lama" required autocomplete="current-password"></div>
      <div class="form-group"><label>Password Baru</label><input type="password" name="password_baru" minlength="8" data-rule="kuat" data-strength required autocomplete="new-password" placeholder="Minimal 8 karakter, huruf &amp; angka"></div>
      <div class="form-group"><label>Ulangi Password Baru</label><input type="password" name="password_ulang" minlength="8" data-match="password_baru" required autocomplete="new-password"></div>
      <button class="btn btn-navy btn-block"><?= icon('shield') ?> Ganti Password</button>
    </form>
  </section>
</div>
<?php clear_old(); app_end();
