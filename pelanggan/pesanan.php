<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();

// Batalkan pesanan (hanya saat masih Menunggu)
if (is_post() && input('aksi') === 'batal') {
    csrf_check();
    $id = (int)input('id_pesanan');
    $st = q_val('SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?', [$id, $pid]);
    if ($st === 'Menunggu') {
        try { ubah_status($id, 'Dibatalkan'); flash('success', 'Pesanan dibatalkan.'); }
        catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    }
    else flash('danger', 'Pesanan yang sudah diproses tidak dapat dibatalkan.');
    redirect('pelanggan/pesanan.php?id=' . $id);
}

$id = (int)get('id', '0');
if (!$id) {
    $id = (int)q_val("SELECT id_pesanan FROM pesanan WHERE id_pelanggan = ? AND status_pesanan NOT IN ('Diambil','Dibatalkan') ORDER BY id_pesanan DESC LIMIT 1", [$pid])
       ?: (int)q_val('SELECT id_pesanan FROM pesanan WHERE id_pelanggan = ? ORDER BY id_pesanan DESC LIMIT 1', [$pid]);
}
$p = $id ? q_row(sql_pesanan() . ' WHERE p.id_pesanan = ? AND p.id_pelanggan = ?', [$id, $pid]) : null;
if (get('id') && !$p) { flash('warning', 'Pesanan tidak ditemukan.'); redirect('pelanggan/pesanan.php'); }
$semua = q_all('SELECT id_pesanan, kode_pesanan, status_pesanan FROM pesanan WHERE id_pelanggan = ? ORDER BY id_pesanan DESC LIMIT 30', [$pid]);

app_start('Detail & Status Pesanan', 'status');

if (!$p) {
    page_head('Detail & Status Pesanan', 'Belum ada pesanan untuk ditampilkan.', '', 'Portal Pelanggan');
    echo '<div class="card empty">' . icon('package', 48) . '<h3>Belum ada pesanan</h3><a class="btn btn-primary btn-pill" href="' . url('pelanggan/pesan.php') . '">' . icon('plus') . ' Pesan Laundry</a></div>';
    app_end();
    exit;
}
$bayar = bayar_dari_row($p);
$sb = status_bayar($bayar, $p);
$detail = detail_biaya((int)$p['id_pesanan']);

$switcher = '<form method="get" class="flex no-print"><select name="id" onchange="this.form.submit()">';
foreach ($semua as $s) $switcher .= '<option value="' . $s['id_pesanan'] . '" ' . selected($s['id_pesanan'], $p['id_pesanan']) . '>' . e($s['kode_pesanan']) . ' · ' . e($s['status_pesanan']) . '</option>';
$switcher .= '</select></form>';
page_head('Detail & Status Pesanan', 'Deskripsi transparan mengenai status cucian, estimasi pengerjaan, dan rincian biaya.', $switcher, 'Portal Pelanggan & Transparansi Layanan'); ?>

<div class="print-only"><h2>Nota Regar's Laundry</h2><p><?= e(app('alamat')) ?> · <?= e(app('telepon')) ?></p></div>

<div class="stat-row">
  <?= stat_card('Pesanan', e($p['kode_pesanan']), 'basket', 'pink', status_badge($p['status_pesanan'])) ?>
  <?= stat_card('Berat Cucian', $p['berat_kg'] !== null ? kg($p['berat_kg']) . ' Netto' : 'Belum ditimbang', 'shirt', 'purple', 'Validasi kasir outlet') ?>
  <?= stat_card('Pembayaran', e($sb), 'wallet', 'green', $bayar ? e(metode_lengkap($bayar)) : '') ?>
  <?= stat_card('Estimasi Selesai', e($p['tanggal_selesai'] ? tgl($p['tanggal_selesai']) : estimasi_selesai($p)), 'truck', 'amber', e(label_pengantaran($p['jenis_pengantaran']))) ?>
</div>

<section class="card">
  <div class="card-head"><div class="card-title"><span class="step-no">1</span><div><h3>Pelacakan Status Pesanan (#<?= e($p['kode_pesanan']) ?>)</h3><p>Dipesan <?= e(tgl($p['tanggal_pesan'])) ?> · <?= $p['kanal_pesanan'] === 'online' ? 'Online' : 'Langsung di outlet' ?></p></div></div><?= status_badge($p['status_pesanan']) ?></div>
  <?php if ($p['status_pesanan'] === 'Menunggu'): ?>
    <div class="note amber mb-2"><?= icon('hourglass', 16) ?><span>Pesanan menunggu diterima &amp; diperiksa admin<?= $p['jenis_pengantaran'] === 'antar_jemput' ? '. Kurir akan menjemput cucian ke alamat Anda.' : '. Silakan antar cucian ke outlet.' ?></span></div>
  <?php endif; ?>
  <?= render_tracker($p) ?>
  <div class="flex between mt-2 wrap"><small class="muted flex gap-sm"><?= icon('shield', 14) ?> Jaminan Higienis: 1 Mesin khusus 1 Pelanggan</small>
    <?php if ($p['status_pesanan'] === 'Menunggu'): ?>
      <form method="post" class="no-print" data-confirm="Batalkan pesanan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id_pesanan" value="<?= (int)$p['id_pesanan'] ?>"><button class="btn btn-danger btn-sm"><?= icon('x', 14) ?> Batalkan Pesanan</button></form>
    <?php endif; ?></div>
</section>

<section class="card">
  <div class="card-head"><div class="card-title"><span class="step-no">2</span><div><h3>Rincian Pesanan</h3><p>Spesifikasi paket pencucian dan instruksi khusus pelanggan</p></div></div></div>
  <div class="grid g2">
    <div class="info-box">
      <div class="flex between mb-2"><div class="card-title"><span class="card-ic" style="background:var(--pink);color:#fff"><?= icon('iron') ?></span><div><span class="label" style="color:var(--pink)">Jenis Layanan</span><b><?= e($p['jenis_layanan']) ?></b></div></div><span class="badge badge-muted"><?= ucfirst($p['kategori']) ?></span></div>
      <dl class="kv">
        <dt>Berat Cucian</dt><dd><?= $p['berat_kg'] !== null ? kg($p['berat_kg']) . ' Netto' : 'Belum ditimbang' ?></dd>
        <dt>Kapasitas Paket</dt><dd>Maks <?= kg($p['berat_maks_kg']) ?></dd>
        <dt>Pengantaran</dt><dd><?= e(label_pengantaran($p['jenis_pengantaran'])) ?></dd>
        <?php if ($p['alamat_jemput']): ?><dt>Alamat Jemput</dt><dd><?= e($p['alamat_jemput']) ?></dd><?php endif; ?>
        <dt>Petugas</dt><dd><?= e($p['nama_admin'] ?? '-') ?></dd>
      </dl>
    </div>
    <div class="info-box">
      <span class="label">Tambahan Layanan / Item Khusus</span>
      <?php if (!$detail): ?><p class="muted">Tidak ada.</p><?php endif; ?>
      <?php foreach ($detail as $d): ?><div class="flex between mb-2"><span class="flex gap-sm"><?= icon('shirt', 15, 'pink') ?> <b style="font-size:13px"><?= (int)$d['jumlah'] ?> <?= e($d['satuan']) ?> <?= e($d['nama_biaya']) ?></b></span><span class="badge badge-pink"><?= rupiah($d['subtotal_biaya']) ?></span></div><?php endforeach; ?>
      <span class="label mt-2">Catatan Pelanggan</span>
      <div class="note blue"><?= icon('message', 15) ?><em><?= nl2br(e($p['catatan_persetujuan'] ?: 'Tidak ada catatan.')) ?></em></div>
      <?php if ($p['catatan_pemeriksaan']): ?><span class="label mt-2">Catatan Pemeriksaan Admin</span><div class="note"><?= icon('clipboard', 15) ?><span><?= e($p['catatan_pemeriksaan']) ?></span></div><?php endif; ?>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-head"><div class="card-title"><span class="step-no">3</span><div><h3>Rincian Biaya &amp; Pembayaran</h3><p>Transparansi nota tagihan Regar's Laundry</p></div></div><?= badge_bayar($sb) ?></div>
  <div class="grid g-main">
    <div><span class="label label-up">Breakdown Komponen Biaya</span><?= render_rincian_biaya($p, $detail) ?></div>
    <div class="total-box">
      <small><?= $p['total_biaya'] === null ? 'Estimasi Biaya (belum ditimbang)' : 'Total Biaya Akhir' ?></small>
      <span class="big"><?= rupiah($p['total_biaya'] ?? $p['harga_paket']) ?></span>
      <?php if ($bayar): ?><small class="muted" style="text-transform:none">Metode: <?= e(metode_lengkap($bayar)) ?> · <?= e(tgl($bayar['tanggal_bayar'])) ?></small><?php endif; ?>
      <div class="flex mt-2 no-print">
        <?php if ($p['total_biaya'] !== null && $sb !== 'Lunas' && $sb !== 'Menunggu Verifikasi' && $p['status_pesanan'] !== 'Dibatalkan'): ?>
          <a class="btn btn-primary" style="flex:1" href="<?= url('pelanggan/pembayaran.php?id=' . $p['id_pesanan']) ?>"><?= icon('wallet') ?> Bayar Sekarang</a>
        <?php endif; ?>
        <a class="btn btn-outline" style="flex:1" href="<?= e(url('nota.php?id=' . $p['id_pesanan'])) ?>"><?= icon('download') ?> Unduh Nota (PDF)</a>
      </div>
      <?php if ($sb === 'Lunas'): ?><a class="btn btn-light btn-block mt-1 no-print" href="<?= e(url_with(['nota' => 1])) ?>"><?= icon('receipt') ?> Lihat Struk Pembayaran</a><?php endif; ?>
    </div>
  </div>
</section>
<?php
if (get('nota')) {
    require_once APP_ROOT . '/includes/struk.php';
    echo modal_struk((int)$p['id_pesanan'], url_close(['nota']), 'E-NOTA / STRUK PEMBAYARAN');
}
app_end();
