<?php
/** Halaman tidak ditemukan / rute tidak diizinkan. */
require_once __DIR__ . '/includes/bootstrap.php';
public_start('Halaman Tidak Ditemukan', ''); ?>
<div class="auth-wrap">
  <div class="auth-card text-center">
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="Regar's Laundry">
    <h1>404</h1>
    <p class="sub">Halaman yang Anda cari tidak tersedia atau Anda tidak memiliki akses ke halaman tersebut.</p>
    <a class="btn btn-primary btn-pill btn-lg mt-1" href="<?= url(user() ? home_for(role()) : 'beranda.php') ?>"><?= icon('home', 16) ?> Kembali ke Beranda</a>
  </div>
</div>
<?php public_end();
