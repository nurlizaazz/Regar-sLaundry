<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();
$me = q_row('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$pid]);
$stempel = (int)q_val('SELECT total_pencucian FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [$pid]);
$target = (int)app('target_stempel');
$vouchers = q_all('SELECT v.*, p.kode_pesanan FROM voucher v LEFT JOIN pesanan p ON p.id_voucher = v.id_voucher WHERE v.id_pelanggan = ? ORDER BY FIELD(v.status_voucher, "tersedia", "digunakan", "kedaluwarsa"), v.id_voucher DESC', [$pid]);
$tersedia = array_filter($vouchers, fn($v) => $v['status_voucher'] === 'tersedia');

app_start('Voucher Pelanggan', 'voucher');
page_head('Voucher & Program Loyalitas', 'Kumpulkan stempel cuci di setiap transaksi dan nikmati cuci gratis untuk pelanggan setia.',
    $tersedia ? '<span class="badge badge-warning" style="padding:10px 16px">' . icon('gift', 14) . ' ' . count($tersedia) . ' Voucher Siap Digunakan!</span>' : '', 'Loyalitas & Hadiah Eksklusif'); ?>

<section class="stamp-card">
  <div class="flex between wrap">
    <div class="card-title"><span class="card-ic" style="background:rgba(255,255,255,.2);color:#fff"><?= icon('tag') ?></span><div><h2 class="mb-0">Kartu Stempel Pelanggan Setia</h2><small><?= e($me['nama_pelanggan']) ?> · ID: #PL-<?= str_pad((string)$pid, 4, '0', STR_PAD_LEFT) ?></small></div></div>
    <span class="badge" style="background:rgba(255,255,255,.15);color:#fff;padding:8px 14px">Progress: <?= $stempel ?> / <?= $target ?> Cuci</span>
  </div>
  <?php if ($tersedia): ?>
    <div class="reward"><div class="flex"><span class="card-ic" style="background:#FBBF24;color:#7C2D12"><?= icon('star') ?></span><div><b>Reward Aktif!</b><br><small>Anda punya <?= count($tersedia) ?> kupon <b style="color:#FDE68A">1× Cuci Gratis (maks. 7 kg)</b> siap dipakai.</small></div></div>
      <a class="btn btn-light btn-pill" href="<?= url('pelanggan/pesan.php') ?>"><?= icon('ticket') ?> Gunakan Kupon Sekarang</a></div>
  <?php endif; ?>
  <div class="flex between mt-3"><b style="font-size:12px;letter-spacing:.04em">STEMPEL TRANSAKSI SELESAI</b><small>Setiap <?= $target ?> stempel otomatis mendapatkan 1× gratis</small></div>
  <div class="stamps">
    <?php for ($i = 1; $i <= $target; $i++): $on = $i <= $stempel; ?>
      <div class="stamp <?= $on ? 'on' : '' ?> <?= $i === $target ? 'gift' : '' ?>"><i><?= icon($i === $target ? 'gift' : ($on ? 'check' : 'washer'), 16) ?></i><?= $i === $target ? 'GRATIS' : 'Cuci #' . $i ?></div>
    <?php endfor; ?>
  </div>
  <small class="mt-2" style="display:block;opacity:.85"><?= icon('info', 13) ?> Stempel otomatis tercatat setiap pesanan selesai di Regar's Laundry.</small>
</section>

<div class="flex between mb-2"><h3 class="mb-0">Voucher Kupon Saya</h3><small class="muted flex gap-sm"><?= icon('tag', 14) ?> Gunakan saat memesan laundry</small></div>
<?php if (!$vouchers): ?><div class="card empty"><?= icon('ticket', 44) ?><p>Belum ada voucher. Selesaikan <?= $target - $stempel ?> cucian lagi untuk mendapatkan 1× cuci gratis!</p></div><?php endif; ?>
<div class="grid g2">
  <?php foreach ($vouchers as $v): ?>
    <div class="voucher-card <?= $v['status_voucher'] !== 'tersedia' ? 'used' : '' ?>">
      <div class="flex between"><div class="card-title"><span class="card-ic"><?= icon('gift') ?></span><div><span class="badge badge-warning sm">Hadiah <?= $target ?>× Cuci</span><h3 class="mb-0 mt-1">GRATIS 1× Cuci Komplit</h3></div></div><?= status_badge($v['status_voucher']) ?></div>
      <p class="mt-2 mb-0">Bebas biaya 1 paket cucian (maks. 7 kg) untuk layanan apa pun.</p>
      <div class="voucher-code"><span class="flex gap-sm"><small class="muted">KODE:</small> <b><?= e($v['kode_voucher']) ?></b></span><small class="muted">Terbit <?= e(tgl($v['tanggal_terbit'], false)) ?></small></div>
      <div class="flex between"><small class="muted"><?= $v['status_voucher'] === 'digunakan' ? 'Dipakai ' . e(tgl($v['tanggal_digunakan'], false)) . ($v['kode_pesanan'] ? ' · ' . e($v['kode_pesanan']) : '') : 'Kapasitas maks. 7 kg' ?></small>
        <?php if ($v['status_voucher'] === 'tersedia'): ?><a class="btn btn-primary btn-sm btn-pill" href="<?= url('pelanggan/pesan.php') ?>">Pakai Kupon <?= icon('arrow-right', 14) ?></a><?php endif; ?></div>
    </div>
  <?php endforeach; ?>
</div>

<section class="card mt-3">
  <div class="card-title mb-2"><span class="card-ic"><?= icon('info') ?></span><div><h3 class="mb-0">Ketentuan Sederhana</h3><small class="muted">Informasi singkat pemakaian voucher Regar's Laundry.</small></div></div>
  <ul class="rincian">
    <li><span>1 kupon berlaku untuk 1 transaksi (gratis 1 paket maks. 7 kg).</span></li>
    <li><span>Pilih kupon di langkah ringkasan saat membuat pesanan laundry.</span></li>
    <li><span>Biaya tambahan item khusus &amp; paket berikutnya tetap dikenakan biaya normal.</span></li>
    <li><span>Pesanan gratis dengan voucher tidak menambah stempel.</span></li>
  </ul>
</section>
<?php app_end();
