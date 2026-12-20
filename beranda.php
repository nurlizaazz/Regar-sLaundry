<?php
require_once __DIR__ . '/includes/bootstrap.php';

$reguler = q_all("SELECT * FROM layanan WHERE kategori = 'reguler' AND status_aktif = 1 ORDER BY harga_paket");
$ekspresMin = q_val("SELECT MIN(harga_paket) FROM layanan WHERE kategori = 'ekspres' AND status_aktif = 1");
$biaya = q_all('SELECT * FROM biaya_tambahan WHERE status_aktif = 1 ORDER BY tarif');
$pesanUrl = user() && role() === 'pelanggan' ? url('pelanggan/pesan.php') : url('login.php');

public_start('Beranda', 'home'); ?>
<section class="container hero">
  <div>
    <h1>Regar's <span>Laundry</span></h1>
    <div class="tagline"><u>Bersih,</u> Wangi, Rapi!</div>
    <p>Solusi laundry praktis dan terpercaya untuk pakaian kesayangan Anda. Hemat waktu, bersih maksimal, wangi tahan lama!</p>
    <a class="btn btn-primary btn-pill btn-lg" href="<?= $pesanUrl ?>">Pesan Sekarang <?= icon('arrow-right') ?></a>
  </div>
  <div class="hero-card">
    <?php if (is_file(__DIR__ . '/assets/img/hero.jpg')): ?>
      <div class="hero-visual"></div><div class="hero-photo" style="background-image:url('<?= asset('img/hero.jpg') ?>')"></div>
    <?php else: ?>
      <div class="hero-visual"><?php for ($i = 0; $i < 6; $i++) echo '<div class="washer"></div>'; ?></div>
    <?php endif; ?>
    <div class="hero-caption">
      <span class="badge badge-pink">LAYANAN HIGIENIS</span>
      <h3>Laundry Bersih &amp; Wangi Premium</h3>
      <small>Dicuci terpisah tiap pelanggan, dijamin rapi!</small>
    </div>
  </div>
</section>

<section class="section" style="background:#fff">
  <div class="container">
    <div class="section-title"><h2>Mengapa Memilih Regar's Laundry?</h2><p>Keunggulan layanan yang membuat pakaian Anda selalu segar &amp; terjaga</p></div>
    <div class="grid g4">
      <div class="feature"><span class="card-ic"><?= icon('sparkles') ?></span><h4>Bersih &amp; Higienis</h4><p>1 Mesin 1 Pelanggan, tidak dicampur dengan pakaian orang lain.</p></div>
      <div class="feature"><span class="card-ic tone-blue"><?= icon('book') ?></span><h4>Wangi Tahan Lama</h4><p>Menggunakan parfum laundry khusus pilihan aroma segar.</p></div>
      <div class="feature"><span class="card-ic tone-amber"><?= icon('truck') ?></span><h4>Antar-Jemput Gratis</h4><p>Layanan penjemputan gratis untuk jarak di bawah <?= e((string)app('radius_maks_km')) ?> KM.</p></div>
      <div class="feature"><span class="card-ic tone-green"><?= icon('shield') ?></span><h4>Garansi Rapih</h4><p>Jika kurang rapi atau kurang wangi, siap dicuci ulang gratis!</p></div>
    </div>
  </div>
</section>

<section class="section" style="background:#fff">
  <div class="container">
    <div class="section-title lined"><h2>Layanan Kami</h2><p>Pilih layanan terbaik sesuai kebutuhan Anda</p></div>
    <div class="grid g4">
      <?php $ic = ['washer', 'layers', 'sparkles']; foreach ($reguler as $i => $l): ?>
        <a class="svc c<?= $i + 1 ?>" href="<?= url('layanan.php') ?>">
          <span class="svc-ic"><?= icon($ic[$i % 3], 22) ?></span>
          <h3><?= e($l['jenis_layanan']) ?></h3>
          <span class="price">Mulai <?= rupiah($l['harga_paket']) ?></span>
          <span class="go"><?= icon('arrow-right', 16) ?></span>
        </a>
      <?php endforeach; ?>
      <a class="svc c4" href="<?= url('layanan.php') ?>">
        <span class="svc-ic"><?= icon('timer', 22) ?></span>
        <h3>Express</h3>
        <span class="price">Mulai <?= rupiah($ekspresMin ?? 0) ?></span>
        <span class="go"><?= icon('arrow-right', 16) ?></span>
      </a>
    </div>
  </div>
</section>

<section class="section" style="background:#fff;padding-top:20px">
  <div class="container">
    <div class="extra-box">
      <div>
        <span class="badge badge-pink" style="background:#fff">S&amp;K LAYANAN</span>
        <h2 class="mt-2">Ketentuan Biaya Tambahan</h2>
        <p>Informasi biaya penanganan khusus item pakaian Anda.</p>
      </div>
      <div class="grid g3">
        <?php foreach ($biaya as $b): ?>
          <div class="extra-item">
            <span class="card-ic" style="width:36px;height:36px;margin:0 auto"><?= icon(str_contains(strtolower($b['nama_biaya']), 'putih') ? 'shirt' : 'layers', 18) ?></span>
            <b><?= e($b['nama_biaya']) ?></b>
            <small><?= str_contains(strtolower($b['nama_biaya']), 'putih') ? 'Dicuci terpisah khusus agar tidak luntur.' : 'Pencucian khusus tekstil tebal.' ?></small>
            <span class="badge <?= str_contains(strtolower($b['nama_biaya']), 'putih') ? 'badge-pink' : 'badge-info' ?>">+ <?= rupiah($b['tarif']) ?> / <?= e($b['satuan']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php public_end();
