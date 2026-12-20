<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');

if (is_post()) {
    csrf_check();
    $id = (int)input('id_keluhan');
    $tanggapan = trim((string)input('tanggapan_admin'));
    $k = q_row('SELECT * FROM keluhan WHERE id_keluhan = ?', [$id]);
    if (!$k) redirect('admin/keluhan.php');
    if (mb_strlen($tanggapan) < 3) { flash('danger', 'Tulis tanggapan terlebih dahulu.'); redirect('admin/keluhan.php?lihat=' . $id); }
    q("UPDATE keluhan SET status_keluhan = 'selesai', tanggapan_admin = ? WHERE id_keluhan = ?", [$tanggapan, $id]);
    $idPesanan = $k['id_pesanan'] ?: q_val('SELECT id_pesanan FROM pesanan WHERE id_pelanggan = ? ORDER BY id_pesanan DESC LIMIT 1', [$k['id_pelanggan']]);
    if ($idPesanan) kirim_notifikasi((int)$k['id_pelanggan'], (int)$idPesanan, 'Keluhan ditanggapi', 'Admin menanggapi keluhan Anda: ' . mb_strimwidth($tanggapan, 0, 160, '…'));
    flash('success', 'Tanggapan terkirim ke pelanggan.');
    redirect('admin/keluhan.php');
}

$cari = get('q'); $f = get('status'); $tglF = get('tanggal');
$where = ['1=1']; $params = [];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
if ($f === 'menunggu') $where[] = "k.status_keluhan IN ('diajukan','diproses')"; elseif ($f === 'ditanggapi') $where[] = "k.status_keluhan = 'selesai'";
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglF)) { $where[] = 'LEFT(k.tanggal_keluhan,10) = ?'; $params[] = $tglF; }
$w = 'WHERE ' . implode(' AND ', $where);
$from = 'FROM keluhan k JOIN pelanggan pl USING (id_pelanggan) LEFT JOIN pesanan p ON p.id_pesanan = k.id_pesanan';
$total = (int)q_val("SELECT COUNT(*) $from $w", $params);
$pg = paginate($total, 10);
$rows = q_all("SELECT k.*, pl.nama_pelanggan, p.kode_pesanan $from $w ORDER BY k.id_keluhan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$pillK = fn($s) => $s === 'selesai' ? pill('Ditanggapi', 'green', 'check-circle') : pill('Menunggu', 'amber', 'clock');

app_start('Keluhan Pelanggan', 'keluhan');
page_head('Keluhan Pelanggan', 'Lihat dan tanggapi keluhan yang disampaikan pelanggan terkait layanan laundry.'); ?>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan..."></div>
  <select name="status" onchange="this.form.submit()"><option value="">Status Keluhan</option><option value="menunggu" <?= selected($f, 'menunggu') ?>>Menunggu</option><option value="ditanggapi" <?= selected($f, 'ditanggapi') ?>>Ditanggapi</option></select>
  <input type="date" name="tanggal" value="<?= e($tglF) ?>" style="width:auto" onchange="this.form.submit()" title="Tanggal Keluhan">
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Keluhan Pelanggan', 'Daftar keluhan pelanggan yang masuk beserta status tanggapan dari admin.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th class="text-center">No</th><th>Tanggal</th><th>Nama Pelanggan</th><th>Isi Keluhan</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada keluhan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $i => $k): ?>
        <tr><td class="text-center"><b><?= $pg['offset'] + $i + 1 ?></b></td><td><?= e(tgl($k['tanggal_keluhan'], false)) ?></td><td><b style="color:var(--ink)"><?= e($k['nama_pelanggan']) ?></b></td>
          <td style="max-width:320px"><?= e(mb_strimwidth(preg_replace('/\n\[Foto: [^\]]+\]$/', '', $k['isi_keluhan']), 0, 60, '…')) ?></td><td class="text-center"><?= $pillK($k['status_keluhan']) ?></td>
          <td class="text-center"><a class="btn-detail" href="<?= e(url_with(['lihat' => $k['id_keluhan']])) ?>"><?= icon('eye', 13) ?> Lihat Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'keluhan') ?>
</section>

<?php
if ($id = (int)get('lihat', '0')):
    $k = q_row("SELECT k.*, pl.nama_pelanggan, p.kode_pesanan $from WHERE k.id_keluhan = ?", [$id]);
    if ($k): $close = url_close(['lihat']);
        if ($k['status_keluhan'] === 'diajukan') q("UPDATE keluhan SET status_keluhan = 'diproses' WHERE id_keluhan = ?", [$id]);
        modal_start('Detail Keluhan', '', 'message', 'sm', $close); ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id_keluhan" value="<?= $id ?>">
      <div class="modal-body">
        <dl class="kv2" style="font-size:13px;border-bottom:1px solid var(--line);padding-bottom:16px">
          <dt class="flex gap-sm"><?= icon('user', 15, 'pink') ?> Nama Pelanggan</dt><span class="c">:</span><dd><?= e($k['nama_pelanggan']) ?></dd>
          <dt class="flex gap-sm"><?= icon('file', 15, 'pink') ?> ID Pesanan</dt><span class="c">:</span><dd><?= e($k['kode_pesanan'] ?? '-') ?></dd>
          <dt class="flex gap-sm"><?= icon('calendar', 15, 'pink') ?> Tanggal Keluhan</dt><span class="c">:</span><dd><?= e(tgl($k['tanggal_keluhan'])) ?></dd>
          <dt class="flex gap-sm"><?= icon('message', 15, 'pink') ?> Status</dt><span class="c">:</span><dd><?= $pillK($k['status_keluhan']) ?></dd>
        </dl>
        <div class="m-sec navy mt-2"><?= icon('message', 16, 'pink') ?> Isi Keluhan</div>
        <?php preg_match('/\[Foto: ([^\]]+)\]/', $k['isi_keluhan'], $mf); ?>
        <p style="color:var(--ink);font-size:13.5px;border-bottom:1px solid var(--line);padding-bottom:16px"><?= nl2br(e(preg_replace('/\n\[Foto: [^\]]+\]$/', '', $k['isi_keluhan']))) ?>
          <?php if (!empty($mf[1])): ?><br><a class="btn-detail mt-1" target="_blank" href="<?= url($mf[1]) ?>"><?= icon('image', 13) ?> Lihat foto lampiran</a><?php endif; ?></p>
        <div class="m-sec navy"><?= icon('message', 16, 'pink') ?> Tanggapan Admin</div>
        <textarea name="tanggapan_admin" rows="4" placeholder="Tulis tanggapan kepada pelanggan..." required><?= e($k['tanggapan_admin']) ?></textarea>
      </div>
      <div class="modal-foot split"><a class="btn btn-outline-pink" href="<?= e($close) ?>">Batal</a><button class="btn btn-primary"><?= icon('send') ?> Kirim Tanggapan</button></div>
    </form>
<?php modal_end(); endif; endif;
app_end();
