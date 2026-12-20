<?php
/** Ganti password wajib setelah login dengan password sementara (revisi 1 & 9). */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$u = q_row('SELECT * FROM users WHERE id_user = ?', [user_id()]);
$wajib = (int)$u['wajib_ganti_password'] === 1;

if (is_post()) {
    csrf_check();
    $lama = (string)input('password_lama'); $baru = (string)input('password_baru'); $ulang = (string)input('password_ulang');
    $err = [];
    if (!verifikasi_password($lama, $u['password_hash'], (int)$u['id_user'])) $err[] = 'Password sementara/saat ini salah.';
    if (!password_kuat($baru)) $err[] = 'Password baru minimal 8 karakter dan memuat huruf serta angka.';
    elseif ($baru === $lama) $err[] = 'Password baru harus berbeda dari password sementara.';
    if ($baru !== $ulang) $err[] = 'Konfirmasi password baru tidak sama.';
    if ($err) { foreach ($err as $m) flash('danger', $m); redirect('ganti_password.php'); }
    q('UPDATE users SET password_hash = ?, wajib_ganti_password = 0, password_sementara_enc = NULL WHERE id_user = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id_user']]);
    session_regenerate_id(true);
    flash('success', 'Password berhasil dibuat. Akun Anda kini siap digunakan.');
    redirect(home_for(role()));
}

public_start('Buat Password Baru', 'login'); ?>
<div class="auth-wrap">
  <form class="auth-card" method="post" autocomplete="off" data-validate novalidate>
    <?= csrf_field() ?>
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry">
    <h1><?= $wajib ? 'Buat Password Baru' : 'Ganti Password' ?></h1>
    <p class="sub"><?= $wajib
        ? 'Halo, ' . e(nama_depan($u['nama'])) . '! Akun Anda dibuat oleh admin dengan password sementara. Demi keamanan, buat password pribadi sebelum melanjutkan.'
        : 'Masukkan password lama dan password baru Anda.' ?></p>
    <?php if ($wajib): ?><div class="alert alert-info" style="margin-bottom:16px"><?= icon('shield', 16) ?><span>Password sementara hanya berlaku untuk login pertama.</span></div><?php endif; ?>
    <div class="form-group"><label class="label-up"><?= $wajib ? 'Password Sementara' : 'Password Saat Ini' ?></label>
      <div class="pass-wrap"><input type="password" name="password_lama" required autocomplete="current-password" placeholder="<?= $wajib ? 'Password dari admin' : 'Password saat ini' ?>"><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
    <div class="form-group"><label class="label-up">Password Baru</label>
      <div class="pass-wrap"><input type="password" name="password_baru" minlength="8" data-rule="kuat" data-strength required autocomplete="new-password" placeholder="Minimal 8 karakter, huruf &amp; angka"><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
    <div class="form-group"><label class="label-up">Ulangi Password Baru</label>
      <div class="pass-wrap"><input type="password" name="password_ulang" minlength="8" data-match="password_baru" required autocomplete="new-password" placeholder="Ketik ulang password baru"><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
    <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit">Simpan Password &amp; Lanjutkan</button>
    <div class="foot"><form method="post" action="<?= e(url('logout.php')) ?>" class="logout-form"><?= csrf_field() ?><button type="submit" class="np-mark2" style="margin:0 auto" data-logout>Keluar dari akun</button></form></div>
  </form>
</div>
<?php public_end();
