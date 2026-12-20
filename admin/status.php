<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');

if (is_post()) {
    csrf_check();
    $id = (int)input('id_pesanan');
    $status = (string)input('status');
    if ($err = cek_ubah_status($id, $status)) flash('danger', $err);
    else {
        try {
            ubah_status($id, $status, user_id());
            flash('success', 'Status ' . q_val('SELECT kode_pesanan FROM pesanan WHERE id_pesanan = ?', [$id]) . " diperbarui menjadi $status. Pelanggan sudah dinotifikasi." . ($status === 'Dibatalkan' ? ' Pembayaran otomatis yang aktif juga sudah dibatalkan di Midtrans.' : ''));
        } catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    }
    redirect('admin/status.php?' . http_build_query(array_filter(['q' => get('q'), 'tahap' => get('tahap'), 'kanal' => get('kanal'), 'hal' => get('hal')])));
}

$cari = get('q'); $tahap = get('tahap'); $fKanal = get('kanal');
$grup = ['baru' => "('Menunggu')", 'proses' => "('Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')", 'selesai' => "('Selesai')", 'diambil' => "('Diambil')", 'batal' => "('Dibatalkan')"];
$where = [isset($grup[$tahap]) ? 'p.status_pesanan IN ' . $grup[$tahap] : "p.status_pesanan <> 'Dibatalkan'"]; $params = [];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
if (in_array($fKanal, ['online', 'langsung'], true)) { $where[] = 'p.kanal_pesanan = ?'; $params[] = $fKanal; }
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY FIELD(p.status_pesanan,'Menunggu','Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing','Selesai','Diambil'), p.id_pesanan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$c = fn($in) => (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN $in");

app_start('Status Pesanan', 'status');
page_head('Pengelolaan Status Pesanan', 'Pantau dan perbarui status pengerjaan laundry sesuai perkembangan pesanan.'); ?>
<div class="kpi-row">
  <?= kpi('Pesanan Baru', (string)$c($grup['baru']), 'Pesanan', 'package', 'blue', '<span class="chip-mini" style="background:var(--blue-50);color:var(--blue)">Menunggu Proses</span>') ?>
  <?= kpi('Sedang Diproses', (string)$c($grup['proses']), 'Pesanan', 'refresh', 'amber', '<span class="chip-mini" style="background:var(--amber-50);color:var(--amber)">Dalam Pengerjaan</span>') ?>
  <?= kpi('Pesanan Selesai', (string)$c($grup['selesai']), 'Pesanan', 'check-circle', 'green', '<span class="chip-mini" style="background:var(--green-50);color:var(--green)">Siap Diambil/Diantar</span>') ?>
  <?= kpi('Pesanan Diambil', (string)$c($grup['diambil']), 'Pesanan', 'bag', 'purple', '<span class="chip-mini" style="background:var(--purple-50);color:var(--purple)">Selesai Diserahkan</span>') ?>
</div>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan..."></div>
  <select name="tahap" onchange="this.form.submit()"><option value="">Status Pengerjaan</option><?php foreach (['baru' => 'Baru', 'proses' => 'Diproses', 'selesai' => 'Selesai', 'diambil' => 'Diambil', 'batal' => 'Dibatalkan'] as $k => $v): ?><option value="<?= $k ?>" <?= selected($tahap, $k) ?>><?= $v ?></option><?php endforeach; ?></select>
  <select name="kanal" onchange="this.form.submit()"><option value="">Sumber Pesanan</option><option value="online" <?= selected($fKanal, 'online') ?>>Online</option><option value="langsung" <?= selected($fKanal, 'langsung') ?>>Langsung</option></select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Status Pesanan', 'Daftar pesanan beserta status pengerjaan laundry yang dapat diperbarui oleh Admin.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pesanan</th><th>Nama Pelanggan</th><th>Jenis Layanan</th><th>Tanggal Pesanan</th><th>Status Pengerjaan</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="5" class="empty">Tidak ada pesanan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): [, $col] = grup_status($r['status_pesanan']); $sb = status_bayar(bayar_dari_row($r), $r); $final = in_array($r['status_pesanan'], ['Diambil', 'Dibatalkan'], true); ?>
        <tr><td class="id-pink" style="font-size:11.5px">#<?= e($r['kode_pesanan']) ?></td>
          <td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b><small><span style="color:<?= $r['kanal_pesanan'] === 'online' ? 'var(--blue)' : 'var(--pink)' ?>">●</span> <?= $r['kanal_pesanan'] === 'online' ? 'Online' : 'Langsung' ?> (<?= e($r['no_hp']) ?>)</small></td>
          <td><?= e($r['jenis_layanan']) ?><?= layanan_sub($r) ?></td><td><?= e(tgl($r['tanggal_pesan'])) ?></td>
          <td><?php if ($final): ?><?= pill_status($r['status_pesanan']) ?>
            <?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= $r['id_pesanan'] ?>">
              <select name="status" class="pill-select <?= $col ?>" data-autosubmit data-confirm-batal="Batalkan pesanan <?= e($r['kode_pesanan']) ?>? Voucher yang dipakai akan dikembalikan." title="Ubah status (hanya tahap berikutnya)">
                <?php $alur = alur_layanan($r['jenis_layanan']); $next = status_berikutnya($r);
                  foreach (array_merge($alur, ['Dibatalkan']) as $s):
                    $lbl = $s === 'Menunggu' ? 'Baru' : $s;
                    $bolehBatal = $s === 'Dibatalkan' && $sb !== 'Lunas' && $r['status_pesanan'] !== 'Selesai';
                    $dis = $s !== $r['status_pesanan'] && !($s === $next && !($s === 'Diambil' && $sb !== 'Lunas')) && !$bolehBatal;
                    $ket = $s === $r['status_pesanan'] ? '' : ($s === 'Diambil' && $s === $next && $sb !== 'Lunas' ? ' (belum lunas)' : ($r['status_pesanan'] === 'Diterima' && $s === 'Dicuci' ? ' (timbang dulu)' : ($s === $next ? ' → berikutnya' : ''))); ?>
                  <option value="<?= $s ?>" <?= selected($r['status_pesanan'], $s) ?> <?= $dis ? 'disabled' : '' ?>><?= $lbl . $ket ?></option>
                <?php endforeach; ?>
              </select></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'pesanan') ?>
</section>
<?php app_end();
