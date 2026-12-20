<?php
require_once __DIR__ . '/includes/bootstrap.php';

$layanan = q_all('SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY kategori, harga_paket');
$reguler = array_values(array_filter($layanan, fn($l) => $l['kategori'] === 'reguler'));
$ekspres = array_values(array_filter($layanan, fn($l) => $l['kategori'] === 'ekspres'));
$biaya = q_all('SELECT * FROM biaya_tambahan WHERE status_aktif = 1 ORDER BY tarif');
$pesanUrl = user() && role() === 'pelanggan' ? url('pelanggan/pesan.php') : url('login.php');
$maks = (int)app('berat_per_paket');
$radius = app('radius_maks_km');
$wa = 'https://wa.me/62' . ltrim(preg_replace('/\D/', '', app('telepon')), '0');

/** Konten kartu sesuai desain Figma (judul, deskripsi, poin keunggulan). */
function info_layanan(string $jenis, string $kategori): array
{
    $j = strtolower($jenis);
    $komplit = str_contains($j, 'gosok') || str_contains($j, 'setrika');
    $lipat = str_contains($j, 'lipat');
    if ($kategori === 'reguler') {
        if ($komplit) return ['Cuci Kering Lipat Setrika', 'Cuci + kering + lipat rapi + setrika pelicin wangi premium ekstra halus siap pakai. Estimasi 2 hari.', ['Setrika uap licin bebas kerut', 'Parfum laundry wangi mewah', 'Garansi setrika ulang jika kusut'], 'sparkles', 'KOMPLIT'];
        if ($lipat) return ['Cuci Kering Lipat', 'Cuci + kering + lipat rapi presisi + packing plastik sealed higienis. Estimasi 2 hari.', ['1 Mesin 1 Pelanggan (Higienis)', 'Lipat rapi presisi & rapi', 'Packing plastik sealed kedap debu'], 'layers', 'fav'];
        return ['Cuci Kering', 'Cuci bersih higienis + pengeringan tuntas, deterjen wangi. Estimasi 2 hari.', ['1 Mesin 1 Pelanggan', 'Deterjen wangi & lembut', 'Belum termasuk lipat / setrika'], 'washer', ''];
    }
    if ($komplit) return ['Ekspres Cuci Kering Lipat Setrika', 'Layanan lengkap cuci kering lipat setrika ekspres 24 jam.', ['Setrika uap licin paripurna', 'Garansi tuntas tepat waktu'], 'sparkles', ''];
    if ($lipat) return ['Ekspres Cuci Kering Lipat', 'Cuci, kering, dan lipat rapi kilat dalam 24 jam.', ['Lipatan presisi rapi cepat', 'Packing sealed kedap air & udara'], 'layers', ''];
    return ['Ekspres Cuci Kering', 'Pengerjaan kilat selesai dalam 24 jam.', ['Prioritas mesin cuci nomor 1', 'Selesai pas < 24 jam'], 'timer', ''];
}

function kartu_layanan(array $l, int $maks, int $pos): string
{
    [$judul, $desc, $poin, $ic, $tag] = info_layanan($l['jenis_layanan'], $l['kategori']);
    $eks = $l['kategori'] === 'ekspres';
    $warna = $eks ? ['yellow', 'blue', 'rose'][$pos % 3] : ['pink', 'white', 'purple'][$pos % 3];
    $icons = $eks ? ['timer', 'zap', 'iron'] : ['washer', 'box', 'iron'];
    $h = '<article class="price-card pc-' . $warna . ($tag === 'fav' ? ' featured' : '') . '">';
    if ($tag === 'fav') $h .= '<span class="ribbon">' . icon('star', 11) . ' TERFAVORIT /<br>REKOMENDASI</span>';
    if ($tag && $tag !== 'fav') $h .= '<span class="corner-badge">' . e($tag) . '</span>';
    $h .= '<span class="pc-ic">' . icon($icons[$pos % 3], 22) . '</span>';
    $h .= '<h3>' . e($judul) . '</h3>';
    $h .= '<p class="pc-price"><b>' . rupiah($l['harga_paket']) . '</b><span>/ maks ' . $maks . ' Kg</span></p>';
    $h .= '<p class="pc-desc">' . e($desc) . '</p><ul class="pc-list">';
    foreach ($poin as $p) {
        $neg = str_starts_with($p, 'Belum');
        $h .= '<li class="' . ($neg ? 'neg' : '') . '">' . icon($neg ? 'minus-circle' : 'check-circle', 14) . e($p) . '</li>';
    }
    return $h . '</ul></article>';
}

public_start('Layanan & Harga', 'layanan'); ?>
<section class="lh-hero">
  <div class="container text-center">
    <span class="lh-chip"><?= icon('check-circle', 12) ?> TARIF &amp; LAYANAN RESMI</span>
    <h1>Daftar Layanan &amp; Transparansi Harga</h1>
    <p>Pilihan layanan pencucian higienis 1 mesin 1 pelanggan dengan harga terjangkau dan transparan</p>
  </div>
</section>

<section class="container lh-body">
  <div class="notice-banner">
    <span class="nb-ic"><?= icon('info', 18) ?></span>
    <div>
      <h3>Ketentuan Kapasitas &amp; Layanan Outlet <span class="badge badge-pink">Penting</span></h3>
      <p>Batas maksimal per nota timbangan paket adalah <b><?= $maks ?> Kg</b>. Hanya menerima layanan antar-jemput dengan radius maksimal <b><?= e((string)$radius) ?> KM</b> dari outlet Regar's Laundry.</p>
    </div>
  </div>

  <div class="lh-section">
    <div class="lh-head">
      <div><h2 class="dot-pink">1. Layanan Reguler (Maksimal <?= $maks ?> Kg)</h2><p>Pengerjaan standar higienis dengan estimasi selesai 2 hari kerja.</p></div>
      <span class="lh-badge pink">ESTIMASI 2 HARI</span>
    </div>
    <div class="grid g3"><?php foreach ($reguler as $i => $l) echo kartu_layanan($l, $maks, $i); ?></div>
  </div>

  <div class="lh-section">
    <div class="lh-head">
      <div><h2 class="dot-amber">2. Layanan Ekspres (Selesai Cepat Kilat)</h2><p>Pilihan layanan kilat prioritas tinggi yang selesai tuntas dalam waktu 2–3 jam.</p></div>
      <span class="lh-badge amber"><?= icon('zap', 12) ?> PRIORITAS 2–3 JAM SELESAI</span>
    </div>
    <div class="grid g3"><?php foreach ($ekspres as $i => $l) echo kartu_layanan($l, $maks, $i); ?></div>
  </div>

  <div class="lh-section">
    <div class="lh-head">
      <div><h2 class="dot-blue">3. Ketentuan Biaya Tambahan &amp; Item Khusus (Satuan)</h2><p>Perlakuan terpisah khusus untuk item bedding tebal dan pakaian putih bebas risiko luntur.</p></div>
    </div>
    <div class="grid g3">
      <?php foreach ($biaya as $b):
        $n = strtolower($b['nama_biaya']);
        if (str_contains($n, 'putih')) { $jdl = 'Baju Putih (Cuci Sendiri / Terpisah)'; $d = 'Dicuci terpisah dalam tabung khusus dengan deterjen pencerah agar serat kain tetap terlindungi dan bebas risiko luntur.'; $ket = 'Perlakuan: tabung terpisah'; $harga = '+' . rupiah($b['tarif']) . ' / baju'; $ic = 'shirt'; $tone = 'pink'; }
        elseif (str_contains($n, 'besar')) { $jdl = $b['nama_biaya']; $d = 'Pencucian selimut tebal ukuran Jumbo / King / Queen dengan perlakuan pelembut khusus.'; $ket = 'Ukuran: Jumbo / King / Queen'; $harga = rupiah($b['tarif']) . ' / ' . $b['satuan']; $ic = 'bed'; $tone = 'blue'; }
        else { $jdl = $b['nama_biaya']; $d = 'Pencucian khusus tekstil tebal ukuran Single / Super Single, dicuci terpisah dan dikeringkan tuntas.'; $ket = 'Ukuran: Single / Super Single'; $harga = rupiah($b['tarif']) . ' / ' . $b['satuan']; $ic = 'bed'; $tone = 'blue'; } ?>
        <article class="extra-card">
          <span class="ec-ic ec-<?= $tone ?>"><?= icon($ic, 18) ?></span>
          <h4><?= e($jdl) ?></h4>
          <p><?= e($d) ?></p>
          <div class="ec-foot"><b class="ec-ket"><?= e($ket) ?></b><b class="<?= $tone === 'pink' ? 'pink' : 'blue' ?>"><?= e($harga) ?></b></div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="cta-banner">
    <span class="cta-chip"><?= icon('send', 12) ?> ANTAR-JEMPUT GRATIS RADIUS <?= e((string)$radius) ?> KM</span>
    <h2>Siap Mencuci Pakaian Anda?</h2>
    <p>Serahkan cucian harian Anda ke Regar's Laundry. Nikmati pakaian bersih higienis, rapi, dan wangi tahan lama tanpa repot.</p>
    <a class="btn btn-pill btn-lg cta-main" href="<?= $pesanUrl ?>"><?= icon('cart') ?> Pesan Laundry Sekarang</a>
    <a class="btn btn-pill btn-lg cta-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('message') ?> Konsultasi via WhatsApp (<?= e(app('telepon')) ?>)</a>
  </div>
</section>
<?php public_end();
