<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (user()) redirect(home_for(role()));

if (is_post()) {
    csrf_check();
    $email = strtolower(trim((string)input('email')));
    $pass = (string)input('password');
    keep_old();
    // Batasi percobaan login (5 kali gagal = tunggu 5 menit).
    $gagal = $_SESSION['login_gagal'] ?? ['n' => 0, 't' => 0];
    if ($gagal['n'] >= 5 && time() - $gagal['t'] < 300) {
        flash('danger', 'Terlalu banyak percobaan login. Coba lagi dalam ' . ceil((300 - (time() - $gagal['t'])) / 60) . ' menit.');
        redirect('login.php');
    }
    if ($email === '' || $pass === '') { flash('danger', 'Email dan password wajib diisi.'); redirect('login.php'); }
    if (!email_valid($email)) { flash('danger', 'Format email tidak valid. Contoh: nama@email.com'); redirect('login.php'); }
    $u = q_row('SELECT * FROM users WHERE LOWER(email) = ?', [$email]);
    if ($u && verifikasi_password($pass, $u['password_hash'], (int)$u['id_user'])) {
        if (($u['status_akun'] ?? 'aktif') !== 'aktif') {
            flash('danger', 'Akun Anda sedang dinonaktifkan. Hubungi admin Regar\'s Laundry untuk mengaktifkan kembali.');
            redirect('login.php');
        }
        unset($_SESSION['login_gagal']);
        clear_old();
        login_user($u);
        if ((int)($u['wajib_ganti_password'] ?? 0) === 1) {
            flash('info', 'Anda masuk menggunakan password sementara. Silakan buat password baru terlebih dahulu.');
            redirect('ganti_password.php');
        }
        flash('success', 'Selamat datang, ' . nama_depan($u['nama']) . '!');
        redirect(home_for($u['role']));
    }
    $_SESSION['login_gagal'] = ['n' => $gagal['n'] + 1, 't' => time()];
    flash('danger', 'Email atau password salah.');
    redirect('login.php');
}

public_start('Login', 'login'); ?>
<div class="auth-wrap">
  <form class="auth-card" method="post" autocomplete="on" data-validate novalidate>
    <?= csrf_field() ?>
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry">
    <h1>Login</h1>
    <p class="sub">Masuk untuk memesan laundry dan memantau cucian Anda</p>
    <div class="form-group">
      <label class="label-up" for="email">Email</label>
      <input id="email" type="email" name="email" placeholder="Masukkan Email Anda" value="<?= e(old('email')) ?>" required autofocus>
    </div>
    <div class="form-group">
      <div class="flex between"><label class="label-up" for="password">Password</label><a href="<?= url('lupa_password.php') ?>" style="font-size:12px;font-weight:600;margin-bottom:6px">Lupa password?</a></div>
      <div class="pass-wrap"><input id="password" type="password" name="password" placeholder="Masukkan Password Anda" required><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div>
    </div>
    <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit">Login</button>
    <div class="foot">Belum punya akun? <a href="<?= url('register.php') ?>"><b>Registrasi Akun Baru</b></a></div>
  </form>
</div>
<?php clear_old(); public_end();
