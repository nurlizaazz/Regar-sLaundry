<?php
/**
 * Halaman struk (revisi 3): hanya berisi struk transaksi yang dipilih, tanpa sidebar/navbar/footer.
 *   ?id=ID_PESANAN&format=cetak  → halaman cetak thermal 80 mm (dialog cetak terbuka otomatis)
 *   ?id=ID_PESANAN&format=pdf    → unduh PDF 80 mm
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/struk.php';
require_login();

$id = (int)get('id');
$pemilik = (int)q_val('SELECT id_pelanggan FROM pesanan WHERE id_pesanan = ?', [$id]);
// Pelanggan hanya boleh membuka struk miliknya sendiri.
if (!$pemilik || (role() === 'pelanggan' && $pemilik !== pelanggan_id())) {
    http_response_code(404);
    exit('Struk tidak ditemukan.');
}
$s = struk_data($id);
if (!$s) { http_response_code(403); exit('Struk hanya dapat dicetak setelah pembayaran lunas.'); }

if (get('format') === 'pdf') struk_pdf($s);
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Struk <?= e($s['id_trx']) ?> · Regar's Laundry</title>
<?= favicon_tags() ?>
<link rel="stylesheet" href="<?= asset('fonts/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>
  @page { size: 80mm auto; margin: 0; }
  html, body { background: #EEF0F5; margin: 0; padding: 0; display: block; min-height: 0; }
  .struk-page { padding: 24px 0; }
  .struk-bar { display: flex; gap: 8px; justify-content: center; margin-bottom: 16px; }
  @media print {
    html, body { background: #fff; }
    .struk-page { padding: 0; }
    .struk-bar { display: none !important; }
    .receipt-80 { box-shadow: none !important; border: 0 !important; border-radius: 0 !important; margin: 0 !important; width: 80mm !important; max-width: 80mm !important; padding: 4mm 4mm 6mm !important; }
  }
</style></head>
<body>
<div class="struk-page">
  <div class="struk-bar">
    <button class="btn btn-primary btn-sm" onclick="window.print()">Cetak</button>
    <a class="btn btn-light btn-sm" href="<?= e(url('struk.php?id=' . $id . '&format=pdf')) ?>">Simpan PDF</a>
    <button class="btn btn-outline-pink btn-sm" onclick="window.close()">Tutup</button>
  </div>
  <?= struk_html($s) ?>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body></html>
