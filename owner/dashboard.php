<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require APP_ROOT . '/includes/chart.php';
require_login('owner');
$today = date('Y-m-d');

$totalPesanan = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan <> 'Dibatalkan'");
$pesananHariIni = (int)q_val('SELECT COUNT(*) FROM pesanan WHERE LEFT(tanggal_pesan,10) = ?', [$today]);
$totalPendapatan = (int)q_val("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0");
$lunasHariIni = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0 AND LEFT(tanggal_bayar,10) = ?", [$today]);
$diproses = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Menunggu','Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')");
$antrean = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Menunggu','Diterima')");
$selesaiHariIni = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Selesai','Diambil') AND LEFT(tanggal_selesai,10) = ?", [$today]);
$siapAmbil = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'");

// Grafik 7 hari terakhir dari view laporan_harian
$harian = [];
foreach (q_all('SELECT tanggal, total_pendapatan FROM laporan_harian WHERE tanggal >= ?', [date('Y-m-d', strtotime('-6 days'))]) as $r) $harian[$r['tanggal']] = (int)$r['total_pendapatan'];
$chart = []; $sum7 = 0;
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $v = $harian[$d] ?? 0; $sum7 += $v;
    $chart[] = ['label' => $i === 0 ? 'Hari ini' : date('j', strtotime($d)) . ' ' . BULAN_PENDEK[(int)date('n', strtotime($d))], 'value' => $v];
}

// Aktivitas operasional
$akt = [];
foreach (q_all(sql_pesanan() . ' ORDER BY p.id_pesanan DESC LIMIT 6') as $r) {
    [$judul, $tone, $ic] = match (true) {
        $r['status_pesanan'] === 'Menunggu' => ['Pesanan Baru', 'pink', 'basket'],
        in_array($r['status_pesanan'], ['Selesai'], true) => ['Pesanan Selesai', 'green', 'check-circle'],
        $r['status_pesanan'] === 'Diambil' => ['Pesanan Diambil', 'amber', 'check-circle'],
        $r['status_pesanan'] === 'Dibatalkan' => ['Pesanan Dibatalkan', 'amber', 'x'],
        default => ['Sedang Diproses', 'blue', 'timer'],
    };
    $akt[] = ['t' => $r['tanggal_pesan'], 'judul' => $judul, 'tone' => $tone, 'ic' => $ic, 'nama' => $r['nama_pelanggan'], 'info' => $r['jenis_layanan'] . ($r['berat_kg'] !== null ? ' | ' . kg($r['berat_kg']) : ''), 'kode' => $r['kode_pesanan']];
}
foreach (q_all("SELECT b.*, p.kode_pesanan, pl.nama_pelanggan FROM pembayaran b JOIN pesanan p USING (id_pesanan) JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE b.status_pembayaran = 'terverifikasi' ORDER BY b.id_pembayaran DESC LIMIT 4") as $r) {
    $akt[] = ['t' => $r['tanggal_bayar'], 'judul' => 'Pembayaran Lunas', 'tone' => 'purple', 'ic' => 'wallet', 'nama' => $r['nama_pelanggan'], 'info' => label_metode($r['metode_pembayaran']) . ' | ' . rupiah($r['jumlah_bayar']), 'kode' => $r['kode_pesanan']];
}
usort($akt, fn($a, $b) => (ts($b['t']) ?? 0) <=> (ts($a['t']) ?? 0));
$akt = array_slice($akt, 0, 6);

app_start('Dashboard Owner', 'dashboard');
page_head('Dashboard Owner', "Pantau aktivitas dan perkembangan usaha Regar's Laundry."); ?>
<div class="stat-row">
  <?= stat_card('Total Pesanan', $totalPesanan . ' <small>Pesanan</small>', 'basket', 'pink', "$pesananHariIni pesanan masuk hari ini", url('owner/pesanan.php')) ?>
  <?= stat_card('Total Pendapatan', '<span class="pink">' . rupiah($totalPendapatan) . '</span>', 'wallet', 'pink', "$lunasHariIni transaksi lunas hari ini", url('owner/transaksi.php?tab=lunas')) ?>
  <?= stat_card('Pesanan Diproses', $diproses . ' <small>Pesanan</small>', 'timer', 'navy', "Antrean &amp; pengerjaan: <b>$antrean</b> menunggu", url('owner/pesanan.php?tab=proses')) ?>
  <?= stat_card('Selesai Hari Ini', '<span class="green">' . $selesaiHariIni . '</span> <small>Pesanan</small>', 'check-circle', 'green', "$siapAmbil siap ambil &amp; diantar", url('owner/pesanan.php?tab=selesai')) ?>
</div>
<div class="grid g-main">
  <section class="card">
    <div class="card-head"><div><h2 class="mb-0">Grafik Pendapatan</h2><p>Pendapatan 7 hari terakhir (pembayaran terverifikasi)</p></div><div class="text-right"><small class="muted">Rata-rata Harian</small><div><b class="pink" style="font:800 20px var(--font-head)"><?= rupiah($sum7 / 7) ?></b></div></div></div>
    <?= svg_line_chart($chart) ?>
    <div class="flex between wrap mt-1" style="border-top:1px solid var(--line);padding-top:12px"><small class="flex gap-sm"><i class="dot-ic" style="width:9px;height:9px"></i> Nominal pendapatan dalam Rupiah per hari</small><small><b>Total 7 hari: <?= rupiah($sum7) ?></b></small></div>
  </section>
  <section class="card">
    <h2>Aktivitas Operasional</h2><p class="muted">Aktivitas pesanan dan transaksi laundry</p>
    <?php if (!$akt): ?><p class="muted">Belum ada aktivitas.</p><?php endif; ?>
    <?php foreach ($akt as $a): ?>
      <div class="activity act-<?= $a['tone'] ?>"><span class="stat-ic tone-<?= $a['tone'] === 'blue' ? 'blue' : $a['tone'] ?>" style="width:36px;height:36px"><?= icon($a['ic'], 17) ?></span>
        <div class="meta"><b><?= e($a['judul']) ?></b><span class="who"><?= e($a['nama']) ?></span><small class="<?= $a['tone'] ?>"><?= e($a['info']) ?></small></div><time><?= e(jam($a['t'])) ?><br><?= e($a['kode']) ?></time></div>
    <?php endforeach; ?>
  </section>
</div>
<?php app_end();
