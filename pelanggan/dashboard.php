<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();
$me = q_row('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$pid]);

$aktif = q_all(sql_pesanan() . " WHERE p.id_pelanggan = ? AND p.status_pesanan NOT IN ('Diambil','Dibatalkan') ORDER BY p.id_pesanan DESC", [$pid]);
$utama = $aktif[0] ?? null;
$jumlahSelesai = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan IN ('Selesai','Diambil')", [$pid]);
$stempel = (int)q_val('SELECT total_pencucian FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [$pid]);
$voucher = (int)q_val("SELECT COUNT(*) FROM voucher WHERE id_pelanggan = ? AND status_voucher = 'tersedia'", [$pid]);
$notif = q_all('SELECT * FROM notifikasi WHERE id_pelanggan = ? ORDER BY id_notifikasi DESC LIMIT 3', [$pid]);
$target = app('target_stempel');

app_start('Dashboard Pelanggan', 'dashboard'); ?>
<section class="welcome">
  <div class="welcome-top">
    <div>
      <h1>Selamat Datang, <?= e(nama_depan($me['nama_pelanggan'])) ?>!</h1>
      <p>Pakaian Anda dirawat dengan standar higienis terbaik — 1 mesin untuk 1 pelanggan, deterjen lembut, dan setrika rapi anti-kusut.</p>
    </div>
    <a class="btn btn-primary btn-pill btn-lg" href="<?= url('pelanggan/pesan.php') ?>"><?= icon('plus-circle') ?> Pesan Laundry Baru</a>
  </div>
  <div class="mini-stats">
    <?php $linkUtama = $utama ? url('pelanggan/pesanan.php?id=' . $utama['id_pesanan']) : url('pelanggan/riwayat.php'); ?>
    <a class="mini mini-link" href="<?= e($linkUtama) ?>"><div class="mini-head">Pesanan Aktif <span class="card-ic" style="width:30px;height:30px"><?= icon('file', 16) ?></span></div>
      <b><?= count($aktif) ?> <span class="pink">Pesanan</span></b>
      <?php if ($utama): ?><small class="pink"><?= e($utama['kode_pesanan']) ?> berjalan</small><?php else: ?><small class="muted">Tidak ada pesanan aktif</small><?php endif; ?></a>
    <a class="mini mini-link" href="<?= e($linkUtama) ?>"><div class="mini-head">Status Laundry <span class="card-ic tone-purple" style="width:30px;height:30px"><?= icon('iron', 16) ?></span></div>
      <b><?= $utama ? e($utama['status_pesanan']) : '-' ?></b>
      <small class="green"><?= $utama ? 'Estimasi: ' . e(estimasi_selesai($utama)) : 'Belum ada cucian diproses' ?></small></a>
    <a class="mini mini-link" href="<?= e(url('pelanggan/riwayat.php')) ?>"><div class="mini-head">Jumlah Pencucian <span class="card-ic tone-blue" style="width:30px;height:30px"><?= icon('washer', 16) ?></span></div>
      <b><?= $jumlahSelesai ?> Transaksi</b><small class="muted">Pesanan selesai</small></a>
    <a class="mini mini-link" href="<?= e(url('pelanggan/voucher.php')) ?>"><div class="mini-head">Voucher <span class="card-ic tone-amber" style="width:30px;height:30px"><?= icon('tag', 16) ?></span></div>
      <b><span class="amber"><?= $stempel ?></span> / <?= $target ?> Stempel</b>
      <small class="amber"><?= $voucher ? "$voucher voucher cuci gratis siap dipakai!" : 'Kumpulkan stempel untuk 1× cuci gratis' ?></small></a>
  </div>
</section>

<div class="grid g-main">
  <section class="card">
    <?php if ($utama): $bayar = bayar_dari_row($utama); ?>
      <div class="card-head">
        <div class="card-title"><span class="card-ic"><?= icon('iron') ?></span><div><span class="eyebrow mb-0">Sedang Dikerjakan</span><h3 class="mb-0">Pesanan #<?= e($utama['kode_pesanan']) ?></h3></div></div>
        <div class="text-right"><small class="muted">Perkiraan Selesai</small><div class="green"><b><?= e(estimasi_selesai($utama)) ?></b></div></div>
      </div>
      <?= render_tracker($utama) ?>
      <div class="grid g3 mt-2">
        <div class="info-box"><span class="label" style="color:var(--navy)">Jenis Layanan</span><b><?= e($utama['jenis_layanan']) ?></b><small class="muted d-block"><?= ucfirst($utama['kategori']) ?> · <?= e(label_pengantaran($utama['jenis_pengantaran'])) ?></small></div>
        <div class="info-box pink"><span class="label">Timbangan Cucian</span><b class="pink"><?= $utama['berat_kg'] !== null ? kg($utama['berat_kg']) . ' Netto' : 'Belum ditimbang' ?></b><small class="muted"><?= $utama['total_biaya'] !== null ? 'Total ' . rupiah($utama['total_biaya']) : 'Menunggu pemeriksaan admin' ?></small></div>
        <div class="info-box green"><span class="label">Status Pembayaran</span><b class="green"><?= e(status_bayar($bayar, $utama)) ?></b><small class="muted"><?= $bayar ? e(label_metode($bayar['metode_pembayaran'])) : 'Bayar setelah cucian ditimbang' ?></small></div>
      </div>
      <div class="flex between mt-2 wrap"><small class="muted flex gap-sm"><?= icon('shield', 14) ?> Jaminan Higienis 1 Mesin 1 Pelanggan (Tidak dicampur)</small>
        <a href="<?= url('pelanggan/pesanan.php?id=' . $utama['id_pesanan']) ?>"><b>Lihat Detail Lengkap →</b></a></div>
    <?php else: ?>
      <div class="empty"><?= icon('washer', 48) ?><h3>Belum ada cucian yang diproses</h3><p>Yuk buat pesanan laundry pertama Anda.</p>
        <a class="btn btn-primary btn-pill" href="<?= url('pelanggan/pesan.php') ?>"><?= icon('plus') ?> Pesan Laundry</a></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h3>Notifikasi Terkini</h3>
    <?php if (!$notif): ?><p class="muted">Belum ada notifikasi.</p><?php endif; ?>
    <?php foreach ($notif as $n): ?>
      <div class="activity <?= $n['status_baca'] ? '' : 'act-pink' ?>"><div class="meta"><b style="color:var(--ink)"><?= e($n['judul']) ?></b><small class="muted"><?= e($n['pesan']) ?></small><small class="pink"><?= e(waktu_lalu($n['tanggal_kirim'])) ?></small></div></div>
    <?php endforeach; ?>
    <a class="dm-foot" href="<?= url('pelanggan/notifikasi.php') ?>">Buka Semua</a>
  </section>
</div>
<?php app_end();
