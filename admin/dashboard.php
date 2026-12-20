<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$today = date('Y-m-d');

$pesananHariIni = (int)q_val('SELECT COUNT(*) FROM pesanan WHERE LEFT(tanggal_pesan,10) = ?', [$today]);
$kemarin = (int)q_val('SELECT COUNT(*) FROM pesanan WHERE LEFT(tanggal_pesan,10) = ?', [date('Y-m-d', strtotime('-1 day'))]);
$pendapatan = (int)q_val("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0 AND LEFT(tanggal_bayar,10) = ?", [$today]);
$lunasHariIni = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND LEFT(tanggal_bayar,10) = ?", [$today]);
$pendingBayar = (int)q_val("SELECT COUNT(*) FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan) WHERE p.total_biaya IS NOT NULL AND p.status_pesanan <> 'Dibatalkan' AND (b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')");
$diproses = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')");
$cuci = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Dicuci','Dikeringkan')");
$setrika = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Disetrika','Packing')");
$selesaiHariIni = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Selesai','Diambil') AND LEFT(tanggal_selesai,10) = ?", [$today]);
$siapAmbil = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'");
$menunggu = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'");
$verif = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'menunggu'");
$order = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE LEFT(tanggal_pesan,10) = ? AND status_pesanan <> 'Dibatalkan'", [$today]);
$tren = $kemarin ? round(($pesananHariIni - $kemarin) / $kemarin * 100) : null;

$terbaru = q_all(sql_pesanan() . ' ORDER BY p.id_pesanan DESC LIMIT 6');

app_start('Dashboard Admin', 'dashboard');
page_head('Dashboard Admin', "Pantau dan kelola aktivitas operasional Regar's Laundry hari ini secara real-time dan terstruktur.",
    '<a class="btn btn-primary btn-pill" href="' . url('admin/pesanan.php?aksi=tambah') . '">' . icon('plus') . ' Tambah Pesanan Langsung</a>'); ?>

<?php if ($menunggu || $verif): ?>
  <div class="alert alert-warning"><?= icon('bell') ?><span><?= $menunggu ? "<b>$menunggu</b> pesanan baru menunggu diterima/diperiksa. " : '' ?><?= $verif ? "<b>$verif</b> bukti pembayaran menunggu verifikasi." : '' ?></span>
    <?php if ($menunggu): ?><a class="btn btn-sm btn-light" href="<?= url('admin/pemeriksaan.php') ?>">Periksa</a><?php endif; ?>
    <?php if ($verif): ?><a class="btn btn-sm btn-light" href="<?= url('admin/pembayaran.php?status=menunggu') ?>">Verifikasi</a><?php endif; ?></div>
<?php endif; ?>

<div class="stat-row">
  <?= stat_card('Total Pesanan Hari Ini', $pesananHariIni . ' <small class="pink">Pesanan</small>', 'file', 'pink', $tren !== null ? icon('trending', 12) . ' ' . ($tren >= 0 ? '+' : '') . $tren . '% dari kemarin' : 'Kemarin: ' . $kemarin, url('admin/pesanan.php')) ?>
  <?= stat_card('Pendapatan Hari Ini', rupiah($pendapatan), 'cash', 'pink', '<span class="badge badge-success sm">' . $lunasHariIni . ' Lunas</span> <span class="badge badge-pink sm">' . $pendingBayar . ' Pending</span>', url('admin/pembayaran.php?status=lunas')) ?>
  <?= stat_card('Pesanan Diproses', $diproses . ' <small class="pink">Pesanan</small>', 'refresh', 'pink', "$cuci Cuci • $setrika Setrika/Packing", url('admin/status.php?tahap=proses')) ?>
  <?= stat_card('Selesai Hari Ini', $selesaiHariIni . ' <small class="green">Pesanan</small>', 'box', 'green', "$siapAmbil siap diambil", url('admin/status.php?tahap=selesai')) ?>
</div>

<section class="card ringkasan">
  <div class="card-title"><span class="card-ic" style="background:var(--pink);color:#fff;width:52px;height:52px"><?= icon('wallet', 24) ?></span><div><h2 class="mb-0">Ringkasan Transaksi Hari Ini</h2><small class="muted">Rekapitulasi pembayaran kasir tunai &amp; QRIS per <?= e(tgl($today, false, false)) ?></small></div></div>
  <div class="flex wrap" style="gap:12px">
    <div class="info-box pink"><span class="label" style="color:var(--ink)">Total Kas Masuk</span><b class="pink" style="font-size:20px"><?= rupiah($pendapatan) ?></b></div>
    <div class="info-box pink"><span class="label" style="color:var(--ink)">Transaksi Lunas</span><b style="font-size:20px"><?= $lunasHariIni ?></b> <small>dari <?= $order ?> order</small></div>
    <div class="info-box pink"><span class="label" style="color:var(--ink)">Belum Lunas</span><b style="font-size:20px"><?= $pendingBayar ?></b> <small>Menunggu Pembayaran</small></div>
  </div>
  <a class="btn btn-primary btn-pill" href="<?= url('admin/pembayaran.php') ?>">Lihat Transaksi →</a>
</section>

<section class="card">
  <div class="card-head"><div><h2 class="mb-0">Pesanan Terbaru <span class="badge badge-pink sm"><?= count($terbaru) ?> Pesanan Terbaru</span></h2><p>Daftar pesanan laundry yang baru masuk ke sistem.</p></div><a href="<?= url('admin/pesanan.php') ?>"><b>Lihat Semua Pesanan →</b></a></div>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pesanan</th><th>Pelanggan</th><th>Tanggal Pesanan</th><th>Jenis Layanan</th><th>Sumber</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php if (!$terbaru): ?><tr><td colspan="7" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
      <?php foreach ($terbaru as $r): ?>
        <tr><td class="code"><?= e($r['kode_pesanan']) ?></td><td><b><?= e($r['nama_pelanggan']) ?></b><small><?= e($r['no_hp']) ?></small></td><td><?= e(tgl($r['tanggal_pesan'])) ?></td>
          <td><?= e($r['jenis_layanan']) ?><small><?= ucfirst($r['kategori']) ?></small></td><td><?= status_badge($r['kanal_pesanan']) ?></td><td><?= status_badge($r['status_pesanan']) ?></td>
          <td><a class="btn btn-soft btn-sm" href="<?= url('admin/pesanan.php?id=' . $r['id_pesanan']) ?>">Lihat Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php app_end();
