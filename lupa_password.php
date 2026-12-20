<?php
/**
 * Lupa Password dengan kode OTP via WhatsApp (revisi 9).
 * 1) Pengguna memasukkan nomor WhatsApp terdaftar → sistem mengirim kode OTP 6 digit
 *    lewat WhatsApp (berlaku 10 menit, disimpan dalam bentuk hash).
 * 2) Pengguna memasukkan kode OTP (maks. 5 kali salah).
 * 3) Pengguna membuat password baru; kode langsung hangus setelah dipakai.
 * Bila token WhatsApp belum diatur (MODE DEMO), kode ditampilkan di layar khusus untuk uji coba lokal.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/whatsapp.php';
if (user()) redirect(home_for(role()));

define('OTP_MENIT', max(3, (int)app('otp_berlaku_menit', 10)));
$st = $_SESSION['lupa'] ?? null;   // ['id_reset','id_user','hp','langkah','exp','demo']
if ($st && $st['exp'] < time()) { unset($_SESSION['lupa']); $st = null; flash('warning', 'Sesi reset password berakhir. Silakan minta kode baru.'); }
$langkah = $st['langkah'] ?? 1;

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');

    if ($aksi === 'kirim') {
        $hp = normal_hp((string)input('no_hp'));
        keep_old();
        if (!hp_valid($hp)) { flash('danger', 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.'); redirect('lupa_password.php'); }
        $terakhir = $_SESSION['lupa_kirim_at'] ?? 0;
        if (time() - $terakhir < 60) { flash('warning', 'Tunggu ' . (60 - (time() - $terakhir)) . ' detik sebelum meminta kode lagi.'); redirect('lupa_password.php'); }
        $_SESSION['lupa_kirim_at'] = time();
        // Cari akun aktif dengan nomor tersebut (dari data akun maupun data pelanggan).
        $u = null;
        foreach (q_all("SELECT u.*, p.no_hp AS hp_pel FROM users u LEFT JOIN pelanggan p ON p.id_user = u.id_user WHERE u.status_akun = 'aktif'") as $r) {
            if (normal_hp($r['no_hp']) === $hp || normal_hp($r['hp_pel']) === $hp) { $u = $r; break; }
        }
        $demo = null; $idReset = 0;
        if ($u) {
            $kode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            q('UPDATE reset_password SET dipakai_at = ? WHERE id_user = ? AND dipakai_at IS NULL', [now_str(), $u['id_user']]);
            q('INSERT INTO reset_password (id_user, kode_hash, dibuat_at, kedaluwarsa_at) VALUES (?,?,?,?)',
                [$u['id_user'], password_hash($kode, PASSWORD_DEFAULT), now_str(), date('Y-m-d H:i:s', time() + OTP_MENIT * 60)]);
            $idReset = (int)db()->lastInsertId();
            $pesan = "*Regar's Laundry*\n\nKode OTP reset password Anda: *$kode*\n\nBerlaku " . OTP_MENIT . " menit dan hanya untuk sekali pakai. JANGAN berikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari Regar's Laundry.";
            if (wa_aktif()) {
                if (!kirim_wa($hp, $pesan)) { flash('danger', 'Kode OTP gagal dikirim ke WhatsApp. Coba lagi beberapa saat atau hubungi kasir di ' . app('telepon') . '.'); redirect('lupa_password.php'); }
            } else {
                $demo = $kode;
            }
        }
        // Pesan yang sama untuk nomor terdaftar/tidak, agar daftar akun tidak bisa ditebak.
        $_SESSION['lupa'] = ['id_reset' => $idReset, 'id_user' => $u ? (int)$u['id_user'] : 0, 'hp' => $hp, 'langkah' => 2,
            'exp' => time() + OTP_MENIT * 60, 'demo' => $demo, 'demo_tanpa_akun' => !$u && !wa_aktif()];
        clear_old();
        redirect('lupa_password.php');
    }

    if ($aksi === 'verifikasi' && $st && $langkah === 2) {
        $kode = preg_replace('/\D/', '', (string)input('kode'));
        $r = $st['id_reset'] ? q_row('SELECT * FROM reset_password WHERE id_reset = ? AND dipakai_at IS NULL', [$st['id_reset']]) : null;
        if (!$r || strtotime($r['kedaluwarsa_at']) < time() || (int)$r['percobaan'] >= 5) {
            if ($r) q('UPDATE reset_password SET dipakai_at = ? WHERE id_reset = ?', [now_str(), $r['id_reset']]);
            unset($_SESSION['lupa']);
            flash('danger', 'Kode tidak valid atau sudah kedaluwarsa. Silakan minta kode baru.');
            redirect('lupa_password.php');
        }
        if (!password_verify($kode, $r['kode_hash'])) {
            q('UPDATE reset_password SET percobaan = percobaan + 1 WHERE id_reset = ?', [$r['id_reset']]);
            $sisa = 4 - (int)$r['percobaan'];
            flash('danger', 'Kode OTP salah.' . ($sisa > 0 ? " Sisa percobaan: $sisa." : ' Kode diblokir, silakan minta kode baru.'));
            redirect('lupa_password.php');
        }
        $_SESSION['lupa']['langkah'] = 3;
        $_SESSION['lupa']['exp'] = time() + 600;
        redirect('lupa_password.php');
    }

    if ($aksi === 'simpan' && $st && $langkah === 3) {
        $baru = (string)input('password'); $ulang = (string)input('password2');
        if (!password_kuat($baru)) { flash('danger', 'Kata sandi baru minimal 8 karakter dan memuat huruf serta angka.'); redirect('lupa_password.php'); }
        if ($baru !== $ulang) { flash('danger', 'Konfirmasi kata sandi tidak sama.'); redirect('lupa_password.php'); }
        $r = q_row('SELECT * FROM reset_password WHERE id_reset = ? AND dipakai_at IS NULL', [$st['id_reset']]);
        if (!$r) { unset($_SESSION['lupa']); flash('danger', 'Sesi reset tidak valid. Silakan ulangi.'); redirect('lupa_password.php'); }
        db()->beginTransaction();
        q('UPDATE users SET password_hash = ?, wajib_ganti_password = 0, password_sementara_enc = NULL WHERE id_user = ?', [password_hash($baru, PASSWORD_DEFAULT), $r['id_user']]);
        q('UPDATE reset_password SET dipakai_at = ? WHERE id_user = ? AND dipakai_at IS NULL', [now_str(), $r['id_user']]);
        db()->commit();
        unset($_SESSION['lupa'], $_SESSION['lupa_kirim_at']);
        flash('success', 'Kata sandi berhasil diperbarui. Silakan login dengan kata sandi baru.');
        redirect('login.php');
    }

    if ($aksi === 'batal') unset($_SESSION['lupa']);
    redirect('lupa_password.php');
}

public_start('Lupa Password', 'login'); ?>
<div class="auth-wrap">
  <div class="auth-card">
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry">
    <?php if ($langkah === 1): ?>
      <h1>Lupa Password?</h1>
      <p class="sub">Masukkan nomor WhatsApp yang terdaftar. Kami akan mengirimkan kode OTP untuk membuat kata sandi baru.</p>
      <div class="steps-mini"><span class="on">1</span><i></i><span>2</span><i></i><span>3</span></div>
      <form method="post" data-validate novalidate>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="kirim">
        <div class="form-group"><label class="label-up lbl-ic"><?= icon('message', 13) ?> Nomor WhatsApp Terdaftar</label><input type="tel" inputmode="tel" pattern="[0-9+ -]{10,17}" name="no_hp" value="<?= e(old('no_hp')) ?>" placeholder="Contoh: 081234567890" required autofocus></div>
        <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit">Kirim Kode OTP via WhatsApp <?= icon('send', 16) ?></button>
      </form>
    <?php elseif ($langkah === 2): ?>
      <h1>Masukkan Kode OTP</h1>
      <p class="sub">Jika nomor <b><?= e(samarkan_hp($st['hp'])) ?></b> terdaftar, kode 6 digit telah dikirim melalui WhatsApp. Kode berlaku <?= OTP_MENIT ?> menit.</p>
      <div class="steps-mini"><span class="done"><?= icon('check', 12) ?></span><i class="on"></i><span class="on">2</span><i></i><span>3</span></div>
      <?php if (!empty($st['demo'])): ?>
        <div class="alert alert-warning" style="margin-bottom:14px"><?= icon('info', 16) ?><span><b>Mode demo</b> (token WhatsApp belum diatur): kode OTP Anda <b class="mono" style="font-size:16px;letter-spacing:3px"><?= e($st['demo']) ?></b>. Isi <code>wa_token</code> di <code>config/app.php</code> agar kode dikirim ke WhatsApp.</span></div>
      <?php elseif (!empty($st['demo_tanpa_akun'])): ?>
        <div class="alert alert-warning" style="margin-bottom:14px"><?= icon('info', 16) ?><span><b>Mode demo:</b> nomor ini tidak terdaftar pada akun aktif mana pun.</span></div>
      <?php endif; ?>
      <form method="post" data-validate novalidate>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="verifikasi">
        <div class="form-group"><label class="label-up lbl-ic"><?= icon('shield', 13) ?> Kode OTP</label>
          <input class="otp-input" type="text" name="kode" data-rule="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus></div>
        <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit">Verifikasi Kode <?= icon('arrow-right', 16) ?></button>
      </form>
      <form method="post" class="text-center mt-1"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><button class="np-mark2" style="margin:0 auto">Ganti nomor / kirim ulang kode</button></form>
    <?php else: ?>
      <h1>Buat Kata Sandi Baru</h1>
      <p class="sub">Kode OTP terverifikasi untuk nomor <b><?= e(samarkan_hp($st['hp'])) ?></b>.</p>
      <div class="steps-mini"><span class="done"><?= icon('check', 12) ?></span><i class="on"></i><span class="done"><?= icon('check', 12) ?></span><i class="on"></i><span class="on">3</span></div>
      <form method="post" data-validate novalidate>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
        <div class="form-group"><label class="label-up lbl-ic"><?= icon('shield', 13) ?> Kata Sandi Baru</label><div class="pass-wrap"><input type="password" name="password" minlength="8" data-rule="kuat" data-strength placeholder="Minimal 8 karakter, huruf &amp; angka" required autofocus><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
        <div class="form-group"><label class="label-up lbl-ic"><?= icon('shield', 13) ?> Konfirmasi Kata Sandi</label><div class="pass-wrap"><input type="password" name="password2" minlength="8" data-match="password" placeholder="Ulangi kata sandi baru" required><button type="button" data-toggle-pass aria-label="Tampilkan sandi"><?= icon('eye', 16) ?></button></div></div>
        <button class="btn btn-primary btn-block btn-pill btn-lg mt-1" type="submit"><?= icon('save', 16) ?> Simpan Kata Sandi</button>
      </form>
    <?php endif; ?>
    <div class="foot">Ingat kata sandi? <a href="<?= url('login.php') ?>"><b>Kembali ke Login</b></a></div>
  </div>
</div>
<?php clear_old(); public_end();
