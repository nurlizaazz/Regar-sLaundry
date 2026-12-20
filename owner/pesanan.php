<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('owner');

$cari = get('q'); $tab = get('tab'); $tahun = get('tahun'); $bulan = get('bulan'); $tglF = get('tanggal'); $urut = get('urut', 'baru');
$where = ['1=1']; $params = [];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
if (preg_match('/^\d{4}$/', $tahun)) { $where[] = 'LEFT(p.tanggal_pesan,4) = ?'; $params[] = $tahun; }
if (preg_match('/^\d{1,2}$/', $bulan)) { $where[] = 'SUBSTR(p.tanggal_pesan,6,2) = ?'; $params[] = str_pad($bulan, 2, '0', STR_PAD_LEFT); }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglF)) { $where[] = 'LEFT(p.tanggal_pesan,10) = ?'; $params[] = $tglF; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', get('dari'))) { $where[] = 'LEFT(p.tanggal_pesan,10) >= ?'; $params[] = get('dari'); }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', get('sampai'))) { $where[] = 'LEFT(p.tanggal_pesan,10) <= ?'; $params[] = get('sampai'); }
$wBase = 'WHERE ' . implode(' AND ', $where);
$tabs = ['' => ['Semua', '1=1'], 'proses' => ['Diproses', "p.status_pesanan IN ('Menunggu','Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')"], 'selesai' => ['Selesai', "p.status_pesanan = 'Selesai'"], 'diambil' => ['Diambil', "p.status_pesanan = 'Diambil'"]];
if (!isset($tabs[$tab])) $tab = '';
$w = $wBase . ' AND ' . $tabs[$tab][1];
$order = ['baru' => 'p.id_pesanan DESC', 'lama' => 'p.id_pesanan ASC', 'berat' => 'p.berat_kg DESC'][$urut] ?? 'p.id_pesanan DESC';
$from = 'FROM pesanan p JOIN pelanggan pl USING (id_pelanggan)';
$total = (int)q_val("SELECT COUNT(*) $from $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY $order LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$cnt = [];
foreach ($tabs as $k => [, $cond]) $cnt[$k] = (int)q_val("SELECT COUNT(*) $from $wBase AND $cond", $params);
if (get('export') === 'pdf') {
    require APP_ROOT . '/includes/pdf.php';
    $semua = q_all(sql_pesanan() . " $w ORDER BY $order", $params);
    $ket = [];
    if ($tab !== '') $ket[] = 'Status: ' . $tabs[$tab][0];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglF)) $ket[] = 'Tanggal ' . tgl($tglF, false);
    else {
        if (preg_match('/^\d{1,2}$/', $bulan)) $ket[] = BULAN_ID[(int)$bulan];
        if (preg_match('/^\d{4}$/', $tahun)) $ket[] = $tahun;
    }
    if ($cari !== '') $ket[] = 'Pencarian "' . $cari . '"';
    $pdf = new LaporanPdf('Data Pemesanan', $ket ? implode(' - ', $ket) : 'Semua pesanan');
    $berat = 0; $nilai = 0; $jml = ['Diproses' => 0, 'Selesai' => 0, 'Diambil' => 0];
    $baris = [];
    foreach ($semua as $i => $r) {
        [$grp] = grup_status($r['status_pesanan']);
        if (isset($jml[$grp])) $jml[$grp]++;
        $berat += (float)$r['berat_kg']; $nilai += (int)$r['total_biaya'];
        $baris[] = [$i + 1, $r['kode_pesanan'], tgl($r['tanggal_pesan'], false), $r['nama_pelanggan'], $r['no_hp'] ?: '-',
            $r['jenis_layanan'] . ' (' . ($r['kategori'] === 'ekspres' ? 'Ekspres' : 'Reguler') . ')', kg($r['berat_kg']),
            $r['total_biaya'] === null ? '-' : rupiah($r['total_biaya']), $r['status_pesanan'], status_bayar($r['id_pembayaran'] ? bayar_dari_row($r) : null, $r)];
    }
    $pdf->ringkasan([['Total Pesanan', count($semua)], ['Diproses', $jml['Diproses']], ['Selesai', $jml['Selesai']], ['Diambil', $jml['Diambil']], ['Total Berat', kg($berat)], ['Nilai Pesanan', rupiah($nilai)]]);
    $pdf->tabel([['No', 3, 'C'], ['ID Pesanan', 15.5, 'L'], ['Tgl Masuk', 8.5, 'L'], ['Pelanggan', 13, 'L'], ['No. HP', 10.5, 'L'], ['Layanan & Paket', 18.5, 'L'], ['Berat', 6, 'R'], ['Total Biaya', 9, 'R'], ['Status', 8.5, 'C'], ['Pembayaran', 13.5, 'C']],
        $baris, $semua ? ['', 'TOTAL', '', count($semua) . ' pesanan', '', '', kg($berat), rupiah($nilai), '', ''] : null, 'Tidak ada pesanan pada filter ini.');
    $pdf->unduh('Data-Pemesanan-' . date('Ymd-His') . '.pdf');
}
$tahunList = array_column(q_all('SELECT DISTINCT LEFT(tanggal_pesan,4) y FROM pesanan ORDER BY y DESC'), 'y');

app_start('Data Pemesanan', 'pesanan'); ?>
<div class="page-head"><div><h1>Data Pemesanan</h1></div></div>
<div class="flex mb-2" style="justify-content:flex-end"><a class="btn btn-primary btn-sm no-print" href="<?= e(url_with(['export' => 'pdf', 'hal' => null, 'lihat' => null])) ?>"><?= icon('download', 15) ?> Unduh Laporan PDF</a></div>

<form class="filter-bar no-print" method="get">
  <input type="hidden" name="tab" value="<?= e($tab) ?>">
  <div class="input-icon" style="max-width:240px"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID (#REQ-...) atau nama..."></div>
  <small class="muted flex gap-sm"><?= icon('filter', 14) ?> Filter:</small>
  <select name="tahun" onchange="this.form.submit()" style="min-width:120px"><option value="">Semua Tahun</option><?php foreach ($tahunList as $y): ?><option value="<?= e($y) ?>" <?= selected($tahun, $y) ?>>Tahun <?= e($y) ?></option><?php endforeach; ?></select>
  <select name="bulan" onchange="this.form.submit()" style="min-width:130px"><option value="">Semua Bulan</option><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= selected($bulan, (string)$m) ?>><?= BULAN_ID[$m] ?></option><?php endfor; ?></select>
  <input type="date" name="tanggal" value="<?= e($tglF) ?>" style="width:auto" onchange="this.form.submit()">
  <small class="muted">Urutan:</small>
  <select name="urut" onchange="this.form.submit()" style="min-width:190px"><option value="baru" <?= selected($urut, 'baru') ?>>Terbaru (Tanggal Masuk)</option><option value="lama" <?= selected($urut, 'lama') ?>>Terlama</option><option value="berat" <?= selected($urut, 'berat') ?>>Berat Terbesar</option></select>
  <a class="btn btn-light btn-sm" href="?"><?= icon('refresh', 14) ?> Reset</a>
</form>

<div class="tabs mb-2 no-print"><?php foreach ($tabs as $k => [$lbl]): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(url_with(['tab' => $k ?: null, 'hal' => null])) ?>"><?= $lbl ?> (<?= $cnt[$k] ?>)</a><?php endforeach; ?></div>

<section class="card flush" style="padding-top:0;overflow:hidden">
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th class="text-center">ID Pesanan</th><th>Pelanggan</th><th class="text-center">Tanggal Masuk</th><th>Layanan &amp; Paket</th><th class="text-center">Berat</th><th class="text-center">Status Pengerjaan</th><th class="text-center no-print">Aksi Nota</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada pesanan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): [$g] = grup_status($r['status_pesanan']); ?>
        <tr><td class="text-center mono" style="font-weight:800;color:var(--ink)">#<?= e($r['kode_pesanan']) ?></td>
          <td><div class="flex"><b class="muted" style="min-width:26px"><?= e(inisial($r['nama_pelanggan'])) ?></b><div><b style="color:var(--ink);font-size:13.5px"><?= e($r['nama_pelanggan']) ?></b><small style="font-size:12.5px;color:var(--text)"><?= e($r['no_hp']) ?></small></div></div></td>
          <td class="text-center"><?= e(tgl($r['tanggal_pesan'], false)) ?></td>
          <td style="color:var(--ink)"><?= e($r['jenis_layanan']) ?><br><b><?= strtoupper($r['kategori']) ?></b></td>
          <td class="text-center"><b style="color:var(--ink)"><?= $r['berat_kg'] !== null ? str_replace(' kg', ' Kg', kg($r['berat_kg'])) : '-' ?></b></td>
          <td class="text-center"><b style="color:var(--ink)"><?= in_array($g, ['Selesai'], true) ? icon('check', 13) . ' ' : '' ?><?= e($g) ?></b></td>
          <td class="text-center no-print"><a class="flex gap-sm" style="justify-content:center;color:var(--ink);font-weight:700" href="<?= e(url_with(['lihat' => $r['id_pesanan']])) ?>"><?= icon('eye', 15) ?> Lihat Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <div style="padding:0 20px"><?= render_pagination($pg, 'pesanan') ?></div>
</section>

<?php
if ($id = (int)get('lihat', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p): $close = url_close(['lihat']); [$g, $gc] = grup_status($p['status_pesanan']);
        $rb = berat_pesanan($p); $paket = $rb['tabung'];
        $row = fn($ic, $l, $v) => '<div class="kv-ic"><span>' . icon($ic, 15) . e($l) . '</span><i>:</i><b>' . $v . '</b></div>'; ?>
  <div class="modal open"><div class="modal-box sm owner-modal">
    <div class="om-head"><h3><?= icon('eye', 24, 'pink') ?> Detail Pesanan</h3><a class="modal-x" href="<?= e($close) ?>"><?= icon('x', 18) ?></a></div>
    <div class="flex gap-sm" style="padding:0 20px 14px"><span class="pill pink" style="font-size:13px;padding:6px 14px"><?= e($p['kode_pesanan']) ?></span><span class="pill <?= $gc ?>" style="font-size:13px;padding:6px 14px"><?= icon('clock', 14) ?> <?= e($g) ?></span></div>
    <div class="modal-body" style="padding-top:0">
      <div class="om-card"><h5><?= icon('bag', 16, 'pink') ?> Informasi Pesanan</h5>
        <?= $row('calendar', 'Tanggal Pesanan', e(tgl($p['tanggal_pesan'])) . ' WIB') ?><?= $row('layers', 'Jenis Layanan', e($p['jenis_layanan'])) ?><?= $row('tag', 'Pilihan Layanan', pill(ucfirst($p['kategori']), 'pink')) ?><?= $row('globe', 'Sumber', $p['kanal_pesanan'] === 'online' ? 'Online' : 'Langsung') ?></div>
      <div class="om-card"><h5><?= icon('user', 16, 'pink') ?> Informasi Pelanggan</h5>
        <?= $row('user', 'Nama', e($p['nama_pelanggan'])) ?><?= $row('phone', 'No. Telepon', e($p['no_hp'])) ?><?= $row('map-pin', 'Alamat', e($p['alamat_pelanggan'] ?: '-')) ?></div>
      <div class="om-card"><h5><?= icon('basket', 16, 'pink') ?> Rincian Laundry</h5>
        <?= $row('scale', 'Berat Cucian', '<b>' . kg($p['berat_kg']) . '</b>') ?><?= $row('box', 'Jumlah Tabung', '<b>' . $paket . ' tabung (≤' . (int)$p['berat_maks_kg'] . ' kg/tabung)</b>') ?><?= $row('cash', 'Harga Dasar', rupiah($p['harga_dasar'] ?? $p['harga_paket']) . '/tabung') ?>
        <?php if ($rb['biaya_lebih'] > 0): ?><?= $row('scale', 'Kelebihan Berat', rupiah($rb['biaya_lebih'])) ?><?php endif; ?>
        <?php foreach (detail_biaya($id) as $d): ?><?= $row('shirt', $d['nama_biaya'], (int)$d['jumlah'] . ' × ' . rupiah($d['harga_satuan'])) ?><?php endforeach; ?>
        <?php if ($p['diskon'] > 0): ?><?= $row('ticket', 'Voucher', '<span class="green">− ' . rupiah($p['diskon']) . '</span>') ?><?php endif; ?>
        <div class="om-total"><span>Total Biaya</span><i>:</i><b><?= $p['total_biaya'] !== null ? rupiah($p['total_biaya']) : 'Belum ditimbang' ?></b></div></div>
      <div class="om-card"><h5><?= icon('truck', 16, 'pink') ?> Antar-Jemput</h5>
        <?= $row('refresh', 'Jenis Layanan', $p['jenis_pengantaran'] === 'antar_jemput' ? 'Jemput dan antar kembali' : 'Antar sendiri ke outlet') ?>
        <?= $row('map-pin', 'Alamat Jemput', e($p['alamat_jemput'] ?: '-')) ?>
        <?= $row('send', 'Jarak', $p['jarak_km'] !== null ? '<span class="green">' . icon('check-circle', 15) . '</span> <b>' . rtrim(rtrim(number_format((float)$p['jarak_km'], 2, ',', ''), '0'), ',') . ' km</b> (≤' . app('radius_maks_km') . ' km)' : '-') ?></div>
      <a class="btn btn-primary btn-block" href="<?= e(url('nota.php?id=' . $id)) ?>"><?= icon('download') ?> Unduh Nota (PDF)</a>
    </div>
  </div></div>
<?php endif; endif;
app_end();
