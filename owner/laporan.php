<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('owner');

$mode = in_array(get('mode'), ['harian', 'bulanan', 'tahunan'], true) ? get('mode') : 'harian';
$bulan = max(1, min(12, (int)get('bulan', date('n'))));
$tahun = max(2000, min(2100, (int)get('tahun', date('Y'))));

// Tentukan rentang periode & daftar baris
$rowsKey = [];
if ($mode === 'harian') {
    $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
    $akhir = date('Y-m-t', strtotime($awal));
    $len = 10;
    for ($d = $akhir; $d >= $awal; $d = date('Y-m-d', strtotime("$d -1 day"))) $rowsKey[] = $d;
    $judulPeriode = '1 – ' . date('t', strtotime($awal)) . ' ' . BULAN_ID[$bulan] . " $tahun";
    $omzet = [];
    foreach (q_all('SELECT * FROM laporan_harian WHERE tanggal BETWEEN ? AND ?', [$awal, $akhir]) as $r) $omzet[$r['tanggal']] = $r;
} elseif ($mode === 'bulanan') {
    $awal = "$tahun-01-01"; $akhir = "$tahun-12-31"; $len = 7;
    for ($m = 12; $m >= 1; $m--) $rowsKey[] = sprintf('%04d-%02d', $tahun, $m);
    $judulPeriode = "Januari – Desember $tahun";
    $omzet = [];
    foreach (q_all('SELECT * FROM laporan_bulanan WHERE bulan LIKE ?', ["$tahun-%"]) as $r) $omzet[$r['bulan']] = $r;
} else {
    $len = 4;
    $minY = (int)(q_val('SELECT MIN(LEFT(tanggal_pesan,4)) FROM pesanan') ?: date('Y'));
    for ($y = (int)date('Y'); $y >= $minY; $y--) $rowsKey[] = (string)$y;
    $awal = "$minY-01-01"; $akhir = date('Y') . '-12-31';
    $judulPeriode = "$minY – " . date('Y');
    $omzet = [];
    foreach (q_all('SELECT LEFT(bulan,4) AS tahun, SUM(jumlah_transaksi) jumlah_transaksi, SUM(total_pendapatan) total_pendapatan FROM laporan_bulanan GROUP BY LEFT(bulan,4)') as $r) $omzet[$r['tahun']] = $r;
}

// Agregat pesanan per periode (berdasarkan tanggal pesan)
$agg = [];
foreach (q_all("SELECT LEFT(p.tanggal_pesan, $len) k, COUNT(*) n, COALESCE(SUM(p.berat_kg),0) berat,
        SUM(p.total_biaya IS NOT NULL AND (b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')) belum
    FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan)
    WHERE p.status_pesanan <> 'Dibatalkan' AND LEFT(p.tanggal_pesan,10) BETWEEN ? AND ? GROUP BY k", [$awal, $akhir]) as $r) $agg[$r['k']] = $r;

$data = []; $tot = ['n' => 0, 'berat' => 0, 'omzet' => 0, 'lunas' => 0, 'belum' => 0];
foreach ($rowsKey as $k) {
    $row = ['k' => $k, 'n' => (int)($agg[$k]['n'] ?? 0), 'berat' => (float)($agg[$k]['berat'] ?? 0), 'omzet' => (int)($omzet[$k]['total_pendapatan'] ?? 0), 'lunas' => (int)($omzet[$k]['jumlah_transaksi'] ?? 0), 'belum' => (int)($agg[$k]['belum'] ?? 0)];
    if ($mode === 'harian' && $k > date('Y-m-d') && !$row['n']) continue; // hari yang belum terjadi
    if ($mode === 'harian' && !$row['n'] && !$row['omzet'] && get('kosong') !== '1') continue;
    foreach ($tot as $t => $_) $tot[$t] += $row[$t];
    $data[] = $row;
}
$label = fn($k) => match ($mode) { 'harian' => tgl($k, false), 'bulanan' => BULAN_ID[(int)substr($k, 5, 2)] . ' ' . substr($k, 0, 4), default => "Tahun $k" };
$range = fn($k) => match ($mode) { 'harian' => [$k, $k], 'bulanan' => [$k . '-01', date('Y-m-t', strtotime($k . '-01'))], default => ["$k-01-01", "$k-12-31"] };

$totalPesananSemua = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan <> 'Dibatalkan'");
$pendapatanSemua = (int)q_val("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0");
$lunasSemua = (int)q_val("SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0");
$belumSemua = (int)q_val("SELECT COUNT(*) FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan) WHERE p.total_biaya IS NOT NULL AND p.status_pesanan <> 'Dibatalkan' AND (b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')");
$persenLunas = ($lunasSemua + $belumSemua) ? round($lunasSemua / ($lunasSemua + $belumSemua) * 100, 1) : 0;
$q = fn($m) => '?' . http_build_query(['mode' => $m, 'bulan' => $bulan, 'tahun' => $tahun]);

if (get('export') === 'pdf') {
    require APP_ROOT . '/includes/pdf.php';
    $pdf = new LaporanPdf('Laporan Usaha ' . ucfirst($mode), 'Periode: ' . $judulPeriode);
    $pdf->ringkasan([['Total Pesanan', $tot['n'] . ' pesanan'], ['Total Berat Cucian', kg($tot['berat'])], ['Total Omzet', rupiah($tot['omzet'])], ['Transaksi Lunas', $tot['lunas']], ['Belum Lunas', $tot['belum']]]);
    $pdf->subjudul('Rekap ' . ['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'][$mode]);
    $baris = [];
    foreach ($data as $i => $r) $baris[] = [$i + 1, $label($r['k']), $r['n'] . ' pesanan', kg($r['berat']), rupiah($r['omzet']), $r['lunas'], $r['belum']];
    $pdf->tabel([['No', 4, 'C'], ['Periode / Tanggal', 22, 'L'], ['Jumlah Pesanan', 14, 'C'], ['Berat Cucian', 13, 'C'], ['Total Omzet', 17, 'R'], ['Transaksi Lunas', 14, 'C'], ['Belum Lunas', 13, 'C']],
        $baris, $data ? ['', 'TOTAL (' . count($data) . ' ' . ['harian' => 'hari', 'bulanan' => 'bulan', 'tahunan' => 'tahun'][$mode] . ')', $tot['n'] . ' pesanan', kg($tot['berat']), rupiah($tot['omzet']), $tot['lunas'], $tot['belum']] : null,
        'Belum ada transaksi pada periode ini.');
    $perLay = q_all("SELECT CONCAT(l.jenis_layanan, CASE WHEN l.kategori = 'ekspres' THEN ' (Ekspres)' ELSE ' (Reguler)' END) nama, COUNT(*) n, COALESCE(SUM(p.berat_kg),0) berat, COALESCE(SUM(p.total_biaya),0) nilai
        FROM pesanan p JOIN layanan l ON l.id_layanan = p.id_layanan
        WHERE p.status_pesanan <> 'Dibatalkan' AND LEFT(p.tanggal_pesan,10) BETWEEN ? AND ?
        GROUP BY l.id_layanan, l.jenis_layanan, l.kategori, l.harga_paket ORDER BY l.kategori DESC, l.harga_paket", [$awal, $akhir]);
    $pdf->subjudul('Rekap Berdasarkan Jenis Layanan');
    $bl = []; $tn = 0; $tb = 0; $tv = 0;
    foreach ($perLay as $i => $l) { $bl[] = [$i + 1, $l['nama'], $l['n'] . ' pesanan', kg($l['berat']), rupiah($l['nilai'])]; $tn += $l['n']; $tb += $l['berat']; $tv += $l['nilai']; }
    $pdf->tabel([['No', 4, 'C'], ['Jenis Layanan', 40, 'L'], ['Jumlah Pesanan', 18, 'C'], ['Total Berat', 18, 'C'], ['Nilai Pesanan', 20, 'R']],
        $bl, $bl ? ['', 'TOTAL', $tn . ' pesanan', kg($tb), rupiah($tv)] : null, 'Belum ada pesanan pada periode ini.');
    $pdf->unduh('Laporan-' . ucfirst($mode) . '-' . ($mode === 'harian' ? sprintf('%04d-%02d', $tahun, $bulan) : ($mode === 'bulanan' ? $tahun : 'Semua')) . '.pdf');
}
app_start('Laporan Usaha', 'laporan');
page_head('Laporan Usaha', '', '<a class="btn btn-primary btn-pill" href="' . e(url_with(['export' => 'pdf', 'rincian' => null])) . '">' . icon('download') . ' Unduh Laporan PDF</a>', 'Laporan Keuangan & Operasional'); ?>
<div class="print-only"><h2>Laporan Usaha Regar's Laundry</h2><p>Periode: <?= e($judulPeriode) ?> (<?= ucfirst($mode) ?>) · Dicetak <?= e(tgl(now_str())) ?></p></div>

<div class="stat-row">
  <?= stat_card('Total Pesanan', $totalPesananSemua, 'clipboard', 'pink', 'Seluruh pesanan tercatat') ?>
  <?= stat_card('Total Pendapatan (Lunas)', '<span class="pink">' . rupiah($pendapatanSemua) . '</span>', 'wallet', 'pink', 'Akumulasi transaksi lunas') ?>
  <?= stat_card('Transaksi Lunas', '<span class="green">' . $lunasSemua . '</span>', 'check-circle', 'green', $persenLunas . '% terverifikasi') ?>
  <?= stat_card('Transaksi Belum Lunas', '<span class="amber">' . $belumSemua . '</span>', 'hourglass', 'amber', 'Menunggu pembayaran') ?>
</div>

<section class="card no-print">
  <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('filter') ?></span><div><h3>Filter Periode Laporan</h3><p>Tentukan rentang penarikan rekapitulasi agregat omzet</p></div></div>
    <div class="tabs"><a class="<?= $mode === 'harian' ? 'active' : '' ?>" href="<?= $q('harian') ?>">Harian</a><a class="<?= $mode === 'bulanan' ? 'active' : '' ?>" href="<?= $q('bulanan') ?>">Bulanan</a><a class="<?= $mode === 'tahunan' ? 'active' : '' ?>" href="<?= $q('tahunan') ?>">Tahunan</a></div></div>
  <form class="filter-bar mb-0" method="get" style="background:var(--pink-50);padding:14px;border-radius:14px">
    <input type="hidden" name="mode" value="<?= $mode ?>">
    <?php if ($mode === 'harian'): ?><select name="bulan"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= selected($bulan, $m) ?>><?= BULAN_ID[$m] ?></option><?php endfor; ?></select><?php endif; ?>
    <?php if ($mode !== 'tahunan'): ?><select name="tahun"><?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 5; $y--): ?><option <?= selected($tahun, $y) ?>><?= $y ?></option><?php endfor; ?></select><?php endif; ?>
    <?php if ($mode === 'harian'): ?><label class="check mb-0"><input type="checkbox" name="kosong" value="1" <?= get('kosong') === '1' ? 'checked' : '' ?>> Tampilkan hari tanpa transaksi</label><?php endif; ?>
    <span style="flex:1"></span>
    <a class="btn btn-light" href="?mode=<?= $mode ?>"><?= icon('refresh', 16) ?> Reset</a>
    <button class="btn btn-primary"><?= icon('filter', 16) ?> Tampilkan Laporan</button>
  </form>
</section>

<section class="card">
  <div class="card-head"><div><h3>Rekapitulasi Pesanan dan Pendapatan</h3><p>Jumlah pesanan &amp; berat berdasarkan tanggal pesan; omzet berdasarkan tanggal pembayaran terverifikasi.</p></div><span class="badge badge-pink">Periode Aktif: <?= e($judulPeriode) ?></span></div>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Periode / Tanggal</th><th class="text-center">Jumlah Pesanan</th><th class="text-center">Berat Cucian</th><th class="text-right">Total Omzet</th><th class="text-center">Transaksi Lunas</th><th class="text-center">Belum Lunas</th><th class="text-center no-print">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$data): ?><tr><td colspan="7" class="empty"><?= icon('chart', 36) ?><br>Belum ada data pada periode ini.</td></tr><?php endif; ?>
      <?php foreach ($data as $r): [$d1, $d2] = $range($r['k']); ?>
        <tr><td><b style="color:var(--ink)">• <?= e($label($r['k'])) ?></b></td><td class="text-center navy"><b><?= $r['n'] ?> Pesanan</b></td><td class="text-center"><?= kg($r['berat']) ?></td>
          <td class="text-right"><b class="pink"><?= rupiah($r['omzet']) ?></b></td><td class="text-center"><span class="badge badge-success"><?= $r['lunas'] ?> Lunas</span></td>
          <td class="text-center"><span class="badge badge-warning"><?= $r['belum'] ?> Pending</span></td>
          <td class="text-center no-print"><a class="btn-detail" href="<?= e(url_with(['rincian' => $r['k']])) ?>">Lihat<br>Rincian</a></td></tr>
      <?php endforeach; ?>
    </tbody>
    <?php if ($data): ?><tfoot><tr><td>TOTAL (<?= count($data) ?> <?= ['harian' => 'hari', 'bulanan' => 'bulan', 'tahunan' => 'tahun'][$mode] ?>)</td><td class="text-center"><?= $tot['n'] ?> Pesanan</td><td class="text-center"><?= kg($tot['berat']) ?></td><td class="text-right pink"><?= rupiah($tot['omzet']) ?></td><td class="text-center green"><?= $tot['lunas'] ?> Lunas</td><td class="text-center amber"><?= $tot['belum'] ?> Pending</td><td class="no-print muted text-center">Akumulasi</td></tr></tfoot><?php endif; ?>
  </table></div>
</section>
<?php
/* ---------- Modal Rincian Laporan ---------- */
$rk = get('rincian');
if (preg_match('/^\d{4}(-\d{2}(-\d{2})?)?$/', $rk)):
    $len = strlen($rk);
    $close = url_close(['rincian']);
    $agg2 = q_row("SELECT COUNT(*) n, COALESCE(SUM(p.berat_kg),0) berat,
        SUM(p.total_biaya IS NOT NULL AND (b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')) belum
        FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan) WHERE p.status_pesanan <> 'Dibatalkan' AND LEFT(p.tanggal_pesan, $len) = ?", [$rk]);
    $uang = q_row("SELECT COUNT(*) n, COALESCE(SUM(jumlah_bayar),0) total FROM pembayaran WHERE status_pembayaran = 'terverifikasi' AND uji = 0 AND LEFT(tanggal_bayar, $len) = ?", [$rk]);
    $perLayanan = q_all("SELECT CONCAT(l.jenis_layanan, CASE WHEN l.kategori = 'ekspres' THEN ' (Ekspres)' ELSE '' END) nama, COUNT(*) n
        FROM pesanan p JOIN layanan l USING (id_layanan) WHERE p.status_pesanan <> 'Dibatalkan' AND LEFT(p.tanggal_pesan, $len) = ? GROUP BY l.id_layanan, l.jenis_layanan, l.kategori, l.harga_paket ORDER BY l.kategori DESC, l.harga_paket", [$rk]);
    $judulR = ['harian', 'bulanan', 'tahunan'][$len === 10 ? 0 : ($len === 7 ? 1 : 2)];
    $tglLabel = $len === 10 ? tgl($rk, false, false) : ($len === 7 ? BULAN_ID[(int)substr($rk, 5, 2)] . ' ' . substr($rk, 0, 4) : 'Tahun ' . $rk); ?>
  <div class="modal open"><div class="modal-box md">
    <div class="modal-head"><span class="mh-ic"><?= icon('file', 22) ?></span><div><h3 class="flex wrap gap-sm" style="color:var(--navy)">Rincian Laporan <?= ucfirst($judulR) ?> <span class="pill pink"><?= e($tglLabel) ?></span></h3><p>Ringkasan aktivitas pesanan dan pendapatan usaha.</p></div><a class="modal-x round" href="<?= e($close) ?>"><?= icon('x', 16) ?></a></div>
    <div class="modal-body">
      <div class="label label-up" style="color:var(--muted)">Ringkasan Operasional <?= $len === 10 ? 'Hari Ini' : 'Periode Ini' ?></div>
      <div class="grid g2" style="gap:12px;margin-bottom:18px">
        <div class="kpi" style="min-height:auto"><small style="text-transform:none;font-weight:500;color:var(--text)">Total Pesanan</small><div class="val"><b style="font-size:20px"><?= (int)$agg2['n'] ?> Pesanan</b></div><span class="kpi-ic tone-pink"><?= icon('bag', 20) ?></span></div>
        <div class="kpi" style="min-height:auto"><small style="text-transform:none;font-weight:500;color:var(--text)">Total Pendapatan</small><div class="val"><b class="pink" style="font-size:20px;color:var(--pink)"><?= rupiah($uang['total']) ?></b></div><span class="kpi-ic tone-pink"><?= icon('wallet', 20) ?></span></div>
        <div class="kpi" style="min-height:auto"><small style="text-transform:none;font-weight:500;color:var(--text)">Transaksi Lunas</small><div class="val"><b style="font-size:20px;color:var(--green)"><?= (int)$uang['n'] ?> Transaksi</b></div><span class="kpi-ic tone-green"><?= icon('check-circle', 20) ?></span></div>
        <div class="kpi" style="min-height:auto"><small style="text-transform:none;font-weight:500;color:var(--text)">Transaksi Belum Lunas</small><div class="val"><b style="font-size:20px;color:var(--amber)"><?= (int)$agg2['belum'] ?> Transaksi</b></div><span class="kpi-ic tone-amber"><?= icon('clock', 20) ?></span></div>
      </div>
      <b style="color:var(--ink)">Rekap Berdasarkan Jenis Layanan</b>
      <table class="mini-tbl mt-1"><thead><tr><th>Jenis Layanan</th><th class="text-right">Jumlah Pesanan</th></tr></thead><tbody>
        <?php if (!$perLayanan): ?><tr><td colspan="2" class="muted text-center">Belum ada pesanan.</td></tr><?php endif; ?>
        <?php foreach ($perLayanan as $l): ?><tr><td><?= e($l['nama']) ?></td><td class="text-right"><?= (int)$l['n'] ?> Pesanan</td></tr><?php endforeach; ?>
        <tr style="background:#FFF7FA"><td><b class="navy">Total</b></td><td class="text-right"><b class="pink"><?= (int)$agg2['n'] ?> Pesanan</b></td></tr>
      </tbody></table>
      <div class="m-box pink flex mt-2" style="justify-content:space-between"><div class="flex"><span class="np-ic"><?= icon('scale', 18, 'pink') ?></span><div><b style="color:var(--ink)">Total Berat Cucian</b><br><small class="muted">Akumulasi timbangan <?= $len === 10 ? 'hari ini' : 'periode ini' ?></small></div></div><b style="font:800 24px var(--font-head);color:var(--navy)"><?= str_replace(' kg', ' kg', kg($agg2['berat'])) ?></b></div>
      <a class="btn btn-outline-pink btn-block btn-sm" href="<?= url('owner/pesanan.php?' . http_build_query($len === 10 ? ['tanggal' => $rk] : ($len === 7 ? ['tahun' => substr($rk, 0, 4), 'bulan' => (int)substr($rk, 5, 2)] : ['tahun' => $rk]))) ?>"><?= icon('eye', 14) ?> Lihat daftar pesanan periode ini</a>
    </div>
    <div class="modal-foot"><a class="btn btn-primary btn-block btn-pill btn-lg" href="<?= e($close) ?>">Tutup</a></div>
  </div></div>
<?php endif;
app_end();
