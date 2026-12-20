<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('owner');

$cari = get('q'); $tab = get('tab'); $urut = get('urut', 'baru');
$where = ['p.total_biaya IS NOT NULL', "p.status_pesanan <> 'Dibatalkan'"]; $params = [];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ? OR CONCAT("TRX-", LPAD(p.id_pesanan,4,"0")) LIKE ?)'; array_push($params, "%$cari%", "%$cari%", "%$cari%"); }
if ($tab === 'lunas') $where[] = "b.status_pembayaran = 'terverifikasi'";
elseif ($tab === 'belum') $where[] = "(b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')";
$w = 'WHERE ' . implode(' AND ', $where);
$from = 'FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) LEFT JOIN pembayaran b USING (id_pesanan)';
$order = $urut === 'lama' ? 'p.id_pesanan ASC' : ($urut === 'nominal' ? 'p.total_biaya DESC' : 'p.id_pesanan DESC');
$total = (int)q_val("SELECT COUNT(*) $from $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY $order LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

if (get('export') === 'pdf') {
    require APP_ROOT . '/includes/pdf.php';
    $semua = q_all(sql_pesanan() . " $w ORDER BY $order", $params);
    $ket = [['' => 'Semua transaksi', 'lunas' => 'Transaksi Lunas', 'belum' => 'Transaksi Belum Lunas'][$tab] ?? 'Semua transaksi'];
    if ($cari !== '') $ket[] = 'Pencarian "' . $cari . '"';
    $pdf = new LaporanPdf('Data Transaksi', implode(' - ', $ket));
    $baris = []; $nLunas = 0; $diterima = 0; $tagihan = 0;
    foreach ($semua as $i => $r) {
        $lunasR = $r['status_pembayaran'] === 'terverifikasi';
        if ($lunasR) { $nLunas++; $diterima += (int)$r['jumlah_bayar']; }
        $tagihan += (int)$r['total_biaya'];
        $baris[] = [$i + 1, kode_trx($r['id_pesanan']), tgl($r['tanggal_bayar'] ?: $r['tanggal_pesan'], false), $r['kode_pesanan'], $r['nama_pelanggan'],
            metode_lengkap($r), rupiah($r['total_biaya']), status_bayar(bayar_dari_row($r), $r)];
    }
    $pdf->ringkasan([['Total Transaksi', count($semua)], ['Lunas', $nLunas], ['Belum Lunas', count($semua) - $nLunas], ['Total Tagihan', rupiah($tagihan)], ['Pembayaran Diterima', rupiah($diterima)]]);
    $pdf->tabel([['No', 3.5, 'C'], ['ID Transaksi', 10, 'L'], ['Tanggal', 10, 'L'], ['ID Pesanan', 15, 'L'], ['Nama Pelanggan', 18, 'L'], ['Metode', 13, 'L'], ['Total Pembayaran', 12, 'R'], ['Status', 14, 'C']],
        $baris, $semua ? ['', 'TOTAL', '', '', count($semua) . ' transaksi', '', rupiah($tagihan), $nLunas . ' lunas'] : null, 'Tidak ada transaksi pada filter ini.');
    $pdf->unduh('Data-Transaksi-' . date('Ymd-His') . '.pdf');
}
$all = q_row("SELECT COUNT(*) n, SUM(b.status_pembayaran = 'terverifikasi') lunas, COALESCE(SUM(CASE WHEN b.status_pembayaran = 'terverifikasi' AND b.uji = 0 THEN b.jumlah_bayar END),0) uang $from WHERE p.total_biaya IS NOT NULL AND p.status_pesanan <> 'Dibatalkan'");
$n = (int)$all['n']; $lunas = (int)$all['lunas']; $belum = $n - $lunas;
$pct = $n ? round($lunas / $n * 100) : 0;

app_start('Data Transaksi', 'transaksi');
page_head('Data Transaksi', 'Pantau seluruh transaksi dan pembayaran pelanggan.', '<a class="btn btn-primary btn-pill" href="' . e(url_with(['export' => 'pdf', 'hal' => null, 'lihat' => null])) . '">' . icon('download') . ' Unduh Laporan PDF</a>'); ?>
<div class="kpi-row">
  <?= kpi('Total Transaksi', (string)$n, '', 'receipt', 'pink', 'Seluruh transaksi tercatat', 'muted') ?>
  <?= kpi('Transaksi Lunas', '<span class="green">' . $lunas . '</span>', '', 'check-circle', 'green', icon('check-circle', 11) . " $pct% Terverifikasi", 'green') ?>
  <?= kpi('Transaksi Belum Lunas', '<span class="amber">' . $belum . '</span>', '', 'hourglass', 'amber', icon('clock', 11) . ' Menunggu Pembayaran', 'amber') ?>
  <?= kpi('Total Pembayaran Diterima', '<span class="pink" style="font-size:22px">' . rupiah($all['uang']) . '</span>', '', 'wallet', 'pink', 'Akumulasi dari transaksi Lunas', 'muted') ?>
</div>

<section class="card flush">
  <form class="filter-bar" method="get" style="padding:0 20px 16px;border-bottom:1px solid var(--line)">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID transaksi, ID pesanan, atau nama pelanggan..."></div>
    <div class="tabs"><?php foreach (['' => 'Semua', 'lunas' => 'Lunas', 'belum' => 'Belum Lunas'] as $k => $v): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(url_with(['tab' => $k ?: null, 'hal' => null])) ?>"><?= $v ?></a><?php endforeach; ?></div>
    <select name="urut" onchange="this.form.submit()" style="min-width:140px"><option value="baru" <?= selected($urut, 'baru') ?>>Terbaru</option><option value="lama" <?= selected($urut, 'lama') ?>>Terlama</option><option value="nominal" <?= selected($urut, 'nominal') ?>>Nominal Terbesar</option></select>
    <a class="btn btn-light btn-sm btn-pill" href="?"><?= icon('refresh', 14) ?> Reset</a>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Transaksi</th><th>Tanggal Transaksi</th><th>ID Pesanan</th><th>Nama Pelanggan</th><th>Metode Pembayaran</th><th>Total Pembayaran</th><th>Status Pembayaran</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): $lunasR = $r['status_pembayaran'] === 'terverifikasi'; ?>
        <tr><td class="mono" style="font-weight:800;color:var(--ink)"><?= kode_trx($r['id_pesanan']) ?></td><td><?= e(tgl($r['tanggal_bayar'] ?: $r['tanggal_pesan'], false)) ?></td>
          <td class="mono pink" style="font-weight:800;font-size:11.5px"><?= e($r['kode_pesanan']) ?></td>
          <td><div class="flex"><span class="avatar sm" style="background:var(--pink-50);color:var(--pink);width:26px;height:26px;font-size:11px"><?= e(mb_substr($r['nama_pelanggan'], 0, 1)) ?></span><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b></div></td>
          <td><?= $r['metode_pembayaran'] ? e(metode_lengkap($r)) : '<em class="muted">Belum dipilih</em>' ?></td>
          <td><b style="color:var(--ink)"><?= rupiah($r['total_biaya']) ?></b></td>
          <td><?= $lunasR ? '<span class="pill dot green">Lunas</span>' : '<span class="pill dot amber">' . ($r['status_pembayaran'] === 'menunggu' ? 'Menunggu Verifikasi' : 'Belum Lunas') . '</span>' ?></td>
          <td class="text-center"><a class="btn-detail soft" href="<?= e(url_with(['lihat' => $r['id_pesanan']])) ?>"><?= icon('eye', 13) ?> Lihat Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <div style="padding:0 20px"><?= render_pagination($pg, 'transaksi') ?></div>
</section>

<?php
if ($id = (int)get('lihat', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p): $close = url_close(['lihat']); $lunasR = $p['status_pembayaran'] === 'terverifikasi';
        $rb = berat_pesanan($p); $paket = $rb['tabung']; ?>
  <div class="modal open"><div class="modal-box sm owner-modal">
    <div class="modal-head" style="border:0;padding-bottom:10px"><span class="mh-ic"><?= icon('receipt', 22) ?></span><div><h3 style="font-weight:600;font-size:16px">Detail Transaksi</h3><p>Arsip Verifikasi Keuangan Owner</p></div><a class="modal-x round" href="<?= e($close) ?>"><?= icon('x', 16) ?></a></div>
    <div class="flex wrap" style="padding:0 24px;gap:8px"><span class="pill pink mono" style="font-size:13px;padding:6px 12px"><?= icon('ticket', 13) ?> <?= kode_trx($p['id_pesanan']) ?></span><span class="pill blue" style="font-size:13px;padding:6px 12px;color:var(--ink)">Pesanan: <b class="mono">#<?= e($p['kode_pesanan']) ?></b></span>
      <span style="margin-left:auto"><?= $lunasR ? '<span class="pill" style="background:#7EF2D8;color:#065F46;font-size:13px;padding:6px 12px">' . icon('check-circle', 13) . ' Lunas</span>' : pill('Belum Lunas', 'amber', 'clock') ?></span></div>
    <div class="modal-body">
      <div class="om-card"><h5 style="border-bottom:1px solid var(--line);padding-bottom:8px"><?= icon('calendar', 16, 'pink') ?> Informasi Transaksi</h5>
        <div class="m-row"><span>Tanggal Pencatatan</span><b style="font-weight:500"><?= e(tgl($p['tanggal_bayar'] ?: $p['tanggal_pesan'])) ?> WIB</b></div>
        <div class="m-row"><span>ID Transaksi</span><b class="mono pink" style="font-weight:500"><?= kode_trx($p['id_pesanan']) ?></b></div>
        <div class="m-row"><span>ID Pesanan Terkait</span><b class="mono" style="font-weight:500">#<?= e($p['kode_pesanan']) ?></b></div>
        <div class="m-row"><span>Metode Pembayaran</span><b style="font-weight:500"><?= e($p['metode_pembayaran'] ? metode_lengkap($p) : 'Belum dipilih') ?></b></div>
        <div class="m-row"><span>Verifikasi Sistem</span><b style="font-weight:500" class="<?= $lunasR ? 'green' : 'amber' ?>">• <?= $lunasR ? 'Tervalidasi' : ($p['status_pembayaran'] === 'menunggu' ? 'Menunggu verifikasi kasir' : 'Belum dibayar') ?></b></div></div>
      <div class="om-card"><h5 style="border-bottom:1px solid var(--line);padding-bottom:8px"><?= icon('user', 16, 'pink') ?> Informasi Pelanggan</h5>
        <div class="m-row"><span>Nama Pelanggan</span><b><?= e($p['nama_pelanggan']) ?></b></div>
        <div class="m-row"><span>No. WhatsApp</span><b style="font-weight:500"><?= icon('message', 13, 'green') ?> <?= e($p['no_hp']) ?></b></div>
        <div class="m-row"><span>Alamat Antar/Jemput</span><b style="font-weight:500"><?= e($p['alamat_jemput'] ?: ($p['alamat_pelanggan'] ?: '-')) ?></b></div></div>
      <div class="om-card"><h5 style="border-bottom:1px solid var(--line);padding-bottom:8px"><?= icon('receipt', 16, 'pink') ?> Rincian Tagihan &amp; Layanan <span class="pill blue" style="margin-left:auto;color:var(--navy);font-weight:500">Tarif Resmi</span></h5>
        <div class="m-row"><span>Jenis Layanan</span><b style="font-weight:500"><?= e($p['jenis_layanan']) ?> (<?= ucfirst($p['kategori']) ?>)</b></div>
        <div class="m-row"><span>Berat Timbangan Cucian</span><b class="pill blue" style="color:var(--ink);font-weight:500"><?= kg($p['berat_kg']) ?></b></div>
        <div class="m-row"><span>Jumlah Tabung</span><b style="font-weight:500"><?= $paket ?> Tabung (≤<?= (int)$p['berat_maks_kg'] ?> kg/tabung)</b></div>
        <div class="m-row"><span>Harga Dasar per Tabung</span><b style="font-weight:500"><?= rupiah($p['harga_dasar']) ?></b></div>
        <?php if ($rb['biaya_lebih'] > 0): ?><div class="m-row"><span>Kelebihan Berat</span><b style="font-weight:500"><?= rupiah($rb['biaya_lebih']) ?></b></div><?php endif; ?>
        <?php foreach (detail_biaya($id) as $d): ?><div class="m-row"><span><?= e($d['nama_biaya']) ?> (<?= (int)$d['jumlah'] ?>)</span><b style="font-weight:500"><?= rupiah($d['subtotal_biaya']) ?></b></div><?php endforeach; ?>
        <?php if ($p['diskon'] > 0): ?><div class="m-row"><span class="green">Voucher cuci gratis</span><b class="green">− <?= rupiah($p['diskon']) ?></b></div><?php endif; ?>
        <div class="om-total" style="grid-template-columns:1fr auto"><span>Total Pembayaran</span><b><?= rupiah($p['total_biaya']) ?></b></div></div>
      <a class="btn btn-light btn-block mb-1" href="<?= e(url('nota.php?id=' . $id)) ?>"><?= icon('download') ?> Unduh Nota (PDF)</a>
      <?php if ($lunasR): ?><a class="btn btn-primary btn-block mb-1" href="<?= e(url('struk.php?id=' . $id . '&format=cetak')) ?>" target="_blank"><?= icon('printer') ?> Lihat / Cetak Struk</a><?php endif; ?>
      <?php if ($p['bukti_pembayaran'] && str_starts_with($p['bukti_pembayaran'], 'uploads/')): ?><a class="btn btn-outline-pink btn-block" target="_blank" href="<?= url($p['bukti_pembayaran']) ?>"><?= icon('image') ?> Lihat Bukti Pembayaran</a><?php endif; ?>
    </div>
  </div></div>
<?php endif; endif;
app_end();
