<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$target = (int)app('target_stempel');

$cari = get('q'); $fV = get('voucher'); $fP = get('progress');
$base = "SELECT pl.id_pelanggan, pl.nama_pelanggan, pl.no_hp, COALESCE(l.total_pencucian,0) stempel,
    (SELECT COUNT(*) FROM pesanan p WHERE p.id_pelanggan = pl.id_pelanggan AND p.status_pesanan IN ('Selesai','Diambil')) total_cuci,
    (SELECT COUNT(*) FROM voucher v WHERE v.id_pelanggan = pl.id_pelanggan AND v.status_voucher = 'tersedia') v_tersedia,
    (SELECT COUNT(*) FROM voucher v WHERE v.id_pelanggan = pl.id_pelanggan AND v.status_voucher = 'digunakan') v_dipakai
    FROM pelanggan pl LEFT JOIN loyalitas_pelanggan l USING (id_pelanggan)";
$where = ['1=1']; $params = [];
if ($cari !== '') { $where[] = '(t.nama_pelanggan LIKE ? OR t.no_hp LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
if ($fV === 'ada') $where[] = 't.v_tersedia > 0'; elseif ($fV === 'tidak') $where[] = 't.v_tersedia = 0';
if ($fP === 'hampir') $where[] = 't.stempel >= ' . max(1, $target - 2); elseif ($fP === 'awal') $where[] = 't.stempel < ' . max(1, $target - 2);
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM ($base) t $w", $params);
$pg = paginate($total, 10);
$rows = q_all("SELECT * FROM ($base) t $w ORDER BY t.id_pelanggan LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

app_start('Pengelolaan Voucher', 'voucher');
page_head('Pengelolaan Voucher', 'Pantau progres loyalitas pelanggan dan kelola voucher yang diperoleh dari transaksi laundry.'); ?>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama atau nomor HP pelanggan..."></div>
  <select name="voucher" onchange="this.form.submit()"><option value="">Status Voucher</option><option value="ada" <?= selected($fV, 'ada') ?>>Punya Voucher</option><option value="tidak" <?= selected($fV, 'tidak') ?>>Tidak Ada Voucher</option></select>
  <select name="progress" onchange="this.form.submit()"><option value="">Progres Pencucian</option><option value="hampir" <?= selected($fP, 'hampir') ?>>Hampir Dapat Voucher</option><option value="awal" <?= selected($fP, 'awal') ?>>Masih Mengumpulkan</option></select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Voucher Pelanggan', 'Pantau jumlah pencucian, progres loyalitas, dan voucher yang tersedia untuk setiap pelanggan.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>No</th><th>ID Pelanggan</th><th>Nama Pelanggan</th><th>No. HP</th><th class="text-center">Total Pencucian</th><th>Progres Loyalitas</th><th class="text-center">Voucher Tersedia</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data.</td></tr><?php endif; ?>
      <?php foreach ($rows as $i => $r): $pct = min(100, round($r['stempel'] / $target * 100)); ?>
        <tr><td><?= $pg['offset'] + $i + 1 ?></td><td class="id-pink"><?= kode_pel($r['id_pelanggan']) ?></td><td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b></td><td><?= e($r['no_hp']) ?></td>
          <td class="text-center"><span class="pill pink" style="padding:3px 10px"><?= (int)$r['total_cuci'] ?></span></td>
          <td><div class="flex between" style="font-size:11px;font-weight:700"><span><?= (int)$r['stempel'] ?>/<?= $target ?></span><span class="pink"><?= $pct ?>%</span></div><div class="progress-bar"><i style="width:<?= $pct ?>%"></i></div></td>
          <td class="text-center"><?= $r['v_tersedia'] ? pill($r['v_tersedia'] . ' Voucher', 'pink', 'ticket') : pill('0 Voucher', 'gray') ?></td>
          <td class="text-center"><a class="btn-detail" href="<?= e(url_with(['lihat' => $r['id_pelanggan']])) ?>"><?= icon('eye', 13) ?> Lihat Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'pelanggan') ?>
</section>

<?php
if ($id = (int)get('lihat', '0')):
    $r = q_row("SELECT * FROM ($base) t WHERE t.id_pelanggan = ?", [$id]);
    if ($r):
        $close = url_close(['lihat']);
        $pct = min(100, round($r['stempel'] / $target * 100));
        $riwayat = [];
        foreach (q_all('SELECT v.*, p.kode_pesanan FROM voucher v LEFT JOIN pesanan p ON p.id_voucher = v.id_voucher WHERE v.id_pelanggan = ? ORDER BY v.id_voucher DESC', [$id]) as $v) {
            if ($v['tanggal_digunakan']) $riwayat[] = [$v['tanggal_digunakan'], 'Voucher digunakan', '(untuk pesanan #' . ($v['kode_pesanan'] ?? '-') . ')', pill('Digunakan', 'gray')];
            $riwayat[] = [$v['tanggal_terbit'], 'Voucher diperoleh', '(' . $v['kode_voucher'] . ')', $v['status_voucher'] === 'kedaluwarsa' ? pill('Kedaluwarsa', 'red') : pill('Diperoleh', 'green')];
        }
        usort($riwayat, fn($a, $b) => (ts($b[0]) ?? 0) <=> (ts($a[0]) ?? 0));
        modal_start('', '', '', 'sm', $close); ?>
    <div class="modal-body" style="padding-top:0">
      <h3 style="font-size:19px;color:#6B1D3B;margin:-26px 0 16px">Detail Voucher Pelanggan</h3>
      <div class="m-box pink flex" style="gap:16px"><span class="big-avatar" style="width:52px;height:52px;margin:0;box-shadow:none;background:#fff"><?= icon('user', 22) ?></span>
        <dl class="kv2" style="font-size:12.5px"><dt>Nama Pelanggan</dt><span class="c">:</span><dd><?= e($r['nama_pelanggan']) ?></dd><dt>No. HP</dt><span class="c">:</span><dd><?= e($r['no_hp']) ?></dd></dl></div>
      <div class="m-sec navy" style="border-bottom:1px solid var(--line);padding-bottom:8px"><?= icon('ticket', 18, 'pink') ?> Informasi Voucher</div>
      <dl class="kv2" style="font-size:12.5px;grid-template-columns:auto auto 1fr">
        <dt>Total Pencucian</dt><span class="c">:</span><dd><?= (int)$r['total_cuci'] ?> kali</dd>
        <dt>Progress Perolehan</dt><span class="c">:</span><dd><?= (int)$r['stempel'] ?>/<?= $target ?> (<?= $pct ?>%)<div class="progress-bar mt-1"><i style="width:<?= $pct ?>%"></i></div></dd>
        <dt>Voucher Tersedia</dt><span class="c">:</span><dd><?= (int)$r['v_tersedia'] ?> voucher</dd>
        <dt>Voucher Digunakan</dt><span class="c">:</span><dd><?= (int)$r['v_dipakai'] ?> voucher</dd>
      </dl>
      <div class="m-sec navy mt-2"><?= icon('clock', 18, 'pink') ?> Riwayat Voucher</div>
      <table class="mini-tbl"><thead><tr><th>Tanggal</th><th>Keterangan</th><th class="text-center">Status</th></tr></thead><tbody>
        <?php if (!$riwayat): ?><tr><td colspan="3" class="muted text-center">Belum ada riwayat voucher.</td></tr><?php endif; ?>
        <?php foreach ($riwayat as [$t, $k, $s, $badge]): ?><tr><td><?= e(tgl($t, false)) ?></td><td><?= e($k) ?><br><small class="muted"><?= e($s) ?></small></td><td class="text-center"><?= $badge ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="modal-foot"><a class="btn btn-outline-pink btn-block btn-lg" href="<?= e($close) ?>">Tutup</a></div>
<?php modal_end(); endif; endif;
app_end();
