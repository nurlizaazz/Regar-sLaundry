<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();

$dari = get('dari'); $sampai = get('sampai'); $sb = get('bayar'); $cari = get('q');
$where = ['p.id_pelanggan = ?']; $params = [$pid];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $where[] = 'LEFT(p.tanggal_pesan,10) >= ?'; $params[] = $dari; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $where[] = 'LEFT(p.tanggal_pesan,10) <= ?'; $params[] = $sampai; }
if ($sb === 'lunas') $where[] = "b.status_pembayaran = 'terverifikasi'";
elseif ($sb === 'belum') $where[] = "(b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi')";
if ($cari !== '') { $where[] = 'p.kode_pesanan LIKE ?'; $params[] = '%' . ltrim($cari, '#') . '%'; }
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM pesanan p LEFT JOIN pembayaran b USING (id_pesanan) $w", $params);
$pg = paginate($total, 8);
$rows = q_all(sql_pesanan() . " $w ORDER BY p.id_pesanan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$frek = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan <> 'Dibatalkan'", [$pid]);
$selesai = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan IN ('Selesai','Diambil')", [$pid]);
$keluar = q_row("SELECT COALESCE(SUM(b.jumlah_bayar),0) total, COUNT(*) n FROM pembayaran b JOIN pesanan p USING (id_pesanan) WHERE p.id_pelanggan = ? AND b.status_pembayaran = 'terverifikasi' AND b.uji = 0", [$pid]);
$terakhir = q_row(sql_pesanan() . " WHERE p.id_pelanggan = ? AND p.status_pesanan <> 'Dibatalkan' ORDER BY p.id_pesanan DESC LIMIT 1", [$pid]);
$hariLalu = $terakhir ? (int)floor((strtotime('today') - strtotime(date('Y-m-d', ts($terakhir['tanggal_pesan'])))) / 86400) : null;

app_start('Riwayat Transaksi', 'riwayat'); ?>
<section class="welcome" style="background:linear-gradient(120deg,#fff 55%,#FFE9F2)">
  <div class="welcome-top">
    <div><span class="pill pink" style="font-size:10.5px"><?= icon('receipt', 12) ?> ARSIP DIGITAL PELANGGAN</span>
      <h1 class="mt-1" style="color:var(--ink)">Riwayat Transaksi</h1>
      <p>Pantau seluruh catatan transaksi laundry Anda. Unduh e-Nota resmi atau pesan kembali paket dalam satu langkah.</p></div>
    <?php if ($terakhir): ?><a class="btn btn-primary btn-pill" href="<?= url('pelanggan/pesan.php?ulang=' . $terakhir['id_pesanan']) ?>"><?= icon('refresh') ?> Pesan Ulang Terakhir</a><?php endif; ?>
  </div>
  <div class="grid g3" style="border-top:1px solid var(--line-pink);padding-top:20px">
    <div class="kpi left-ic" style="background:#F6F7FC"><span class="kpi-ic tone-pink" style="border-radius:50%"><?= icon('washer', 20) ?></span><div><small>Frekuensi Cuci</small><div class="val"><b><?= $frek ?></b> <span class="pink">Kali Layanan</span></div><em class="green"><?= icon('check-circle', 11) ?> <?= $selesai ?> pesanan selesai</em></div></div>
    <div class="kpi left-ic" style="background:#F6F7FC"><span class="kpi-ic tone-pink" style="border-radius:50%"><?= icon('cash', 20) ?></span><div><small>Total Pengeluaran</small><div class="val"><b><?= rupiah($keluar['total']) ?></b></div><em class="muted"><?= icon('receipt', 11) ?> <?= (int)$keluar['n'] ?> Nota Terbit</em></div></div>
    <div class="kpi left-ic" style="background:#F6F7FC"><span class="kpi-ic tone-blue" style="border-radius:50%"><?= icon('clock', 20) ?></span><div><small>Cucian Terakhir</small><div class="val"><b><?= $hariLalu === null ? '-' : ($hariLalu === 0 ? 'Hari Ini' : $hariLalu . ' Hari Lalu') ?></b></div><?php if ($terakhir): ?><em class="pink">• <?= e($terakhir['jenis_layanan']) ?> <?= e(strtolower(grup_status($terakhir['status_pesanan'])[0])) ?></em><?php endif; ?></div></div>
  </div>
</section>

<section class="card flush" style="padding-top:0">
  <form method="get" style="padding:20px">
    <div class="grid g4" style="gap:14px">
      <div><label style="font-size:11px">Dari Tanggal</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
      <div><label style="font-size:11px">Sampai Tanggal</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
      <div><label style="font-size:11px">Status Pembayaran</label><select name="bayar"><option value="">Semua Status</option><option value="lunas" <?= selected($sb, 'lunas') ?>>Lunas</option><option value="belum" <?= selected($sb, 'belum') ?>>Belum Lunas</option></select></div>
      <div><label style="font-size:11px">Cari Transaksi / Nota</label><div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari #REQ-XXXX..."></div></div>
    </div>
    <div class="flex between mt-2" style="border-top:1px solid var(--line);padding-top:14px"><a class="flex gap-sm" style="font-size:12.5px;font-weight:600" href="?"><?= icon('refresh', 14) ?> Reset Filter</a><button class="btn btn-primary btn-pill btn-sm"><?= icon('filter', 14) ?> Terapkan Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pesanan</th><th>Tanggal Transaksi</th><th>Jenis Layanan &amp; Catatan</th><th>Total Biaya</th><th>Status Pembayaran</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): [$g, $gc] = grup_status($r['status_pesanan']); $bs = status_bayar(bayar_dari_row($r), $r); ?>
        <tr><td><b style="color:var(--ink);font-size:13px">#<?= e($r['kode_pesanan']) ?></b><?php if (!in_array($g, ['Selesai', 'Diambil', 'Dibatalkan'], true)): ?> <span class="pink">●</span><?php endif; ?><small class="<?= $gc ?>" style="font-weight:700"><?= e($r['status_pesanan'] === 'Menunggu' ? 'Menunggu Diproses' : ($g === 'Diproses' ? 'Sedang ' . $r['status_pesanan'] : $r['status_pesanan'])) ?></small></td>
          <td><?= e(tgl($r['tanggal_pesan'], false)) ?><small><?= e(jam($r['tanggal_pesan'])) ?></small></td>
          <td><b class="<?= $g === 'Diproses' || $g === 'Baru' ? 'pink' : '' ?>" style="<?= $g === 'Diproses' || $g === 'Baru' ? '' : 'color:var(--ink)' ?>"><?= e($r['jenis_layanan']) ?></b><small><?= $r['berat_kg'] !== null ? kg($r['berat_kg']) . ' • ' : '' ?><?= ucfirst($r['kategori']) ?> <?= (int)$r['estimasi_hari'] ?> Hari<?= $r['catatan_persetujuan'] ? ' • ' . e(mb_strimwidth($r['catatan_persetujuan'], 0, 40, '…')) : '' ?></small></td>
          <td><b class="<?= $bs === 'Lunas' ? '' : 'pink' ?>" style="<?= $bs === 'Lunas' ? 'color:var(--ink)' : '' ?>"><?= $r['total_biaya'] !== null ? rupiah($r['total_biaya']) : 'Menunggu timbang' ?></b></td>
          <td><?= $bs === 'Lunas' ? '<span class="pill" style="background:#7EF2D8;color:#064E3B">' . icon('check-circle', 12) . ' Lunas ' . e($r['metode_pembayaran'] === 'qris' ? 'QRIS' : ($r['metode_pembayaran'] === 'transfer' ? 'Transfer' : 'Kasir')) . '</span>' : pill_bayar($bs) ?></td>
          <td class="text-center"><div class="flex gap-sm" style="justify-content:center">
            <a class="icon-btn" style="width:32px;height:32px;border-radius:50%;background:#EEF2FF;border:0" href="<?= url('pelanggan/pesanan.php?id=' . $r['id_pesanan']) ?>" title="Lihat detail"><?= icon('eye', 15) ?></a>
            <?php if ($bs === 'Lunas'): ?><a class="icon-btn" style="width:32px;height:32px;border-radius:50%;background:var(--pink-50);border:0;color:var(--pink)" href="<?= e(url('pelanggan/pesanan.php?id=' . $r['id_pesanan'] . '&nota=1')) ?>" title="e-Nota"><?= icon('receipt', 15) ?></a>
            <?php elseif ($r['total_biaya'] !== null && $r['status_pesanan'] !== 'Dibatalkan'): ?><a class="icon-btn" style="width:32px;height:32px;border-radius:50%;background:var(--pink-50);border:0;color:var(--pink)" href="<?= url('pelanggan/pembayaran.php?id=' . $r['id_pesanan']) ?>" title="Bayar"><?= icon('wallet', 15) ?></a><?php endif; ?>
          </div></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <div style="padding:0 20px"><?= render_pagination($pg, 'transaksi') ?></div>
</section>
<?php app_end();
