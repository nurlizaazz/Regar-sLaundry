<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (user()) redirect(home_for(role()));

if (is_post()) {
    csrf_check();
    $nama = input('nama');
    $email = strtolower(input('email'));
    $hp = input('no_hp');
    $alamat = input('alamat');
    $pass = (string)input('password');
    $pass2 = (string)input('password2');

    $err = [];
    if (mb_strlen($nama) < 3) $err[] = 'Nama minimal 3 karakter.';
    elseif (!preg_match("/^[\\p{L} .'-]+$/u", $nama)) $err[] = 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.';
    if (!email_valid($email)) $err[] = 'Format email tidak valid. Contoh: nama@email.com';
    if (!hp_valid($hp)) $err[] = 'Nomor HP/WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx (10–13 digit).';
    if (!password_kuat($pass)) $err[] = 'Kata sandi minimal 8 karakter dan memuat huruf serta angka.';
    if ($pass !== $pass2) $err[] = 'Konfirmasi kata sandi tidak sama.';
    if (!$err && email_terpakai($email)) $err[] = 'Email sudah terdaftar. Silakan login atau gunakan fitur Lupa Password.';
    // Pelanggan lama (tanpa akun) dengan nomor HP sama akan dihubungkan, bukan dibuat ganda.
    $pelLama = null;
    if (!$err) {
        foreach (q_all('SELECT * FROM pelanggan') as $r) if (normal_hp($r['no_hp']) === normal_hp($hp)) { $pelLama = $r; break; }
        if ($pelLama && $pelLama['id_user']) $err[] = 'Nomor HP sudah terdaftar pada akun lain. Silakan login atau hubungi admin.';
        elseif (!$pelLama && hp_terpakai($hp)) $err[] = 'Nomor HP sudah terdaftar pada akun lain.';
    }

    if ($err) {
        keep_old();
        foreach ($err as $m) flash('danger', $m);
        redirect('register.php');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $hp = normal_hp($hp);
    q("INSERT INTO users (nama, email, password_hash, no_hp, alamat, role, created_at) VALUES (?,?,?,?,?, 'pelanggan', ?)",
        [$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $hp, $alamat ?: null, now_str()]);
    $idUser = (int)$pdo->lastInsertId();
    if ($pelLama) {
        q('UPDATE pelanggan SET id_user = ?, nama_pelanggan = ?, no_hp = ?, alamat = COALESCE(?, alamat) WHERE id_pelanggan = ?', [$idUser, $nama, $hp, $alamat ?: null, $pelLama['id_pelanggan']]);
        pastikan_loyalitas((int)$pelLama['id_pelanggan']);
    } else {
        q('INSERT INTO pelanggan (id_user, nama_pelanggan, no_hp, alamat, dibuat_at) VALUES (?,?,?,?,?)', [$idUser, $nama, $hp, $alamat ?: null, now_str()]);
        pastikan_loyalitas((int)$pdo->lastInsertId());
    }
    $pdo->commit();

    clear_old();
    login_user(q_row('SELECT * FROM users WHERE id_user = ?', [$idUser]));
    flash('success', 'Registrasi berhasil. Selamat datang di Regar\'s Laundry!');
    redirect('pelanggan/dashboard.php');
}

public_start('Registrasi', 'register'); ?>
<div class="auth-wrap">
  <form class="auth-card" method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry">
    <h1>Registrasi</h1>
    <p class="sub">Daftar sekarang untuk kemudahan pemesanan &amp; pantau cucian Anda</p>
    <div class="form-group"><label class="label-up lbl-ic"><?= icon('user', 13) ?> Nama Lengkap</label><input type="text" name="nama" data-rule="nama" minlength="3" maxlength="120" autocomplete="name" value="<?= e(old('nama')) ?>" placeholder="Masukkan Nama Lengkap Anda" required></div>
    <div class="form-group"><label class="label-up lbl-ic"><?= icon('message', 13) ?> Nomor WhatsApp</label><input type="tel" inputmode="tel" pattern="[0-9+ -]{10,17}" title="Format 08xxxxxxxxxx (10–13 digit)" name="no_hp" value="<?= e(old('no_hp')) ?>" placeholder="Masukkan Nomor Whatsapp Anda" required></div>
    <div class="form-group"><label class="label-up lbl-ic"><?= icon('message', 13) ?> Email</label><input type="email" name="email" value="<?= e(old('email')) ?>" placeholder="Masukkan Email Anda" required></div>
    <div class="form-group"><label class="label-up lbl-ic"><?= icon('shield', 13) ?> Kata Sandi</label><div class="pass-wrap"><input type="password" name="password" minlength="8" data-rule="kuat" data-strength autocomplete="new-password" placeholder="Minimal 8 karakter" required><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
    <div class="form-group"><label class="label-up lbl-ic"><?= icon('shield', 13) ?> Konfirmasi Sandi</label><div class="pass-wrap"><input type="password" name="password2" minlength="8" data-match="password" autocomplete="new-password" placeholder="Ulangi kata sandi" required><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
    <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit">Daftar Sekarang <?= icon('arrow-right', 16) ?></button>
    <div class="foot">Sudah punya akun? <a href="<?= url('login.php') ?>"><b>Masuk Sekarang</b></a></div>
  </form>
</div>
<?php clear_old(); public_end();
