<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');

if (is_post()) {
    csrf_check();
    $id = (int)input('id_pesanan');
    $p = q_row('SELECT * FROM pesanan WHERE id_pesanan = ?', [$id]);
    if (!$p || !in_array($p['status_pesanan'], ['Menunggu', 'Diterima', 'Ditimbang'], true)) {
        flash('danger', 'Pesanan tidak dapat diperiksa pada status ini.');
        redirect('admin/pemeriksaan.php');
    }
    // Nominal tagihan tidak boleh berubah selama ada pembayaran yang aktif/lunas (QRIS/VA di Midtrans memakai nominal lama).
    $stBayar = q_val('SELECT status_pembayaran FROM pembayaran WHERE id_pesanan = ?', [$id]);
    if (in_array($stBayar, ['menunggu', 'terverifikasi'], true)) {
        flash('danger', $stBayar === 'terverifikasi' ? 'Tagihan sudah lunas, berat dan biaya tidak dapat diubah lagi.'
            : 'Masih ada pembayaran yang aktif/menunggu verifikasi untuk tagihan ini. Selesaikan, tolak, atau minta pelanggan membatalkannya sebelum menimbang ulang.');
        redirect('admin/pemeriksaan.php');
    }
    $berat = (float)str_replace(',', '.', (string)input('berat_kg'));
    if ($berat <= 0 || $berat > 200) { flash('danger', 'Berat cucian aktual wajib diisi (kg).'); redirect('admin/pemeriksaan.php?periksa=' . $id); }
    $kondisi = input('kondisi') === 'catatan' ? trim((string)input('catatan_pemeriksaan')) : 'Baik';
    if ($kondisi === '') $kondisi = 'Ada catatan kondisi';
    // SRS Batasan Sistem no. 5: perubahan jenis layanan hanya atas permintaan/persetujuan pelanggan.
    $idLayananBaru = (int)input('id_layanan', $p['id_layanan']);
    if ($idLayananBaru && $idLayananBaru !== (int)$p['id_layanan']) {
        $lama = q_row('SELECT * FROM layanan WHERE id_layanan = ?', [$p['id_layanan']]);
        $baru = q_row('SELECT * FROM layanan WHERE id_layanan = ? AND status_aktif = 1', [$idLayananBaru]);
        if (!$baru) { flash('danger', 'Layanan pengganti tidak valid.'); redirect('admin/pemeriksaan.php?periksa=' . $id); }
        if (!input('setuju_ganti')) { flash('danger', 'Perubahan jenis layanan wajib disetujui pelanggan. Centang konfirmasi persetujuan pelanggan.'); redirect('admin/pemeriksaan.php?periksa=' . $id); }
        $ket = trim((string)input('catatan_ganti'));
        $log = '[Ganti layanan ' . tgl(now_str()) . ': ' . $lama['jenis_layanan'] . ' (' . $lama['kategori'] . ') → ' . $baru['jenis_layanan'] . ' (' . $baru['kategori'] . '), disetujui pelanggan' . ($ket ? ' — ' . $ket : '') . ']';
        q('UPDATE pesanan SET id_layanan = ?, persetujuan_layanan_at = ?, catatan_persetujuan = TRIM(CONCAT(COALESCE(catatan_persetujuan, ""), "\n", ?)) WHERE id_pesanan = ?', [$idLayananBaru, now_str(), $log, $id]);
        kirim_notifikasi((int)$p['id_pelanggan'], $id, 'Perubahan jenis layanan', "Pesanan {$p['kode_pesanan']}: layanan diubah dari {$lama['jenis_layanan']} ({$lama['kategori']}) menjadi {$baru['jenis_layanan']} ({$baru['kategori']}) sesuai persetujuan Anda.");
    }
    if ($p['status_pesanan'] === 'Menunggu') ubah_status($id, 'Diterima', user_id());
    simpan_pemeriksaan($id, $berat, $kondisi, array_map('intval', (array)($_POST['addon'] ?? [])), user_id());
    redirect('admin/pemeriksaan.php?berhasil=' . $id);
}

/* ---------- Daftar ---------- */
$cari = get('q'); $f = get('status'); $fKanal = get('kanal');
$where = ["p.status_pesanan IN ('Menunggu','Diterima','Ditimbang')"]; $params = [];
if ($f === 'menunggu') $where = ["p.status_pesanan = 'Menunggu'"];
elseif ($f === 'dalam') $where = ["p.status_pesanan = 'Diterima'"];
elseif ($f === 'selesai') $where = ["p.status_pesanan = 'Ditimbang'"];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
if (in_array($fKanal, ['online', 'langsung'], true)) { $where[] = 'p.kanal_pesanan = ?'; $params[] = $fKanal; }
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY FIELD(p.status_pesanan,'Menunggu','Diterima','Ditimbang'), p.id_pesanan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$cMenunggu = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'");
$cDalam = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Diterima'");
$cSelesai = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Ditimbang'");

app_start('Pemeriksaan & Penimbangan', 'periksa');
page_head('Pemeriksaan & Penimbangan', 'Periksa kondisi cucian dan catat berat aktual untuk menentukan biaya layanan.'); ?>
<div class="kpi-row three">
  <?= kpi_left('Menunggu Pemeriksaan', "$cMenunggu Pesanan", 'message', 'blue') ?>
  <?= kpi_left('Dalam Pemeriksaan', "$cDalam Pesanan", 'scale', 'amber') ?>
  <?= kpi_left('Selesai Diperiksa', "$cSelesai Pesanan", 'check-circle', 'pink') ?>
</div>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan..."></div>
  <select name="status" onchange="this.form.submit()"><option value="">Status Pemeriksaan</option><option value="menunggu" <?= selected($f, 'menunggu') ?>>Menunggu Pemeriksaan</option><option value="dalam" <?= selected($f, 'dalam') ?>>Dalam Pemeriksaan</option><option value="selesai" <?= selected($f, 'selesai') ?>>Selesai Diperiksa</option></select>
  <select name="kanal" onchange="this.form.submit()"><option value="">Sumber Pesanan</option><option value="online" <?= selected($fKanal, 'online') ?>>Online</option><option value="langsung" <?= selected($fKanal, 'langsung') ?>>Langsung</option></select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Pemeriksaan Pesanan', 'Daftar pesanan yang menunggu, sedang, atau telah selesai diperiksa dan ditimbang.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pesanan</th><th>Nama Pelanggan</th><th>Tanggal Pesanan</th><th>Jenis Layanan</th><th class="text-center">Sumber</th><th class="text-center">Status Pemeriksaan</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada pesanan yang perlu diperiksa.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr style="<?= $r['status_pesanan'] === 'Menunggu' ? 'background:#FFFAFC' : '' ?>"><td class="id-pink">#<?= e($r['kode_pesanan']) ?></td><td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b><small><?= e($r['no_hp']) ?></small></td><td><?= e(tgl($r['tanggal_pesan'])) ?></td>
          <td><b style="color:var(--ink)"><?= e($r['jenis_layanan']) ?></b><br><span class="tag-sm"><?= str_contains(strtolower($r['jenis_layanan']), 'gosok') ? 'Komplit' : ucfirst($r['kategori']) ?></span></td>
          <td class="text-center"><?= sumber_badge($r['kanal_pesanan'], true) ?></td>
          <td class="text-center"><?= match ($r['status_pesanan']) { 'Menunggu' => pill('Menunggu Pemeriksaan', 'amber', 'hourglass'), 'Diterima' => pill('Dalam Pemeriksaan', 'blue'), default => pill('Selesai Diperiksa', 'green', 'check-circle') } ?></td>
          <td class="text-center"><?php if ($r['status_pesanan'] === 'Ditimbang'): ?><a class="btn-detail" href="<?= e(url_with(['rincian' => $r['id_pesanan']])) ?>"><?= icon('receipt', 13) ?> Rincian<br>Biaya</a><a class="muted" style="display:block;font-size:11px;margin-top:4px" href="<?= e(url_with(['periksa' => $r['id_pesanan']])) ?>">Ubah hasil</a>
            <?php else: ?><a class="btn-detail soft" href="<?= e(url_with(['periksa' => $r['id_pesanan']])) ?>"><?= icon('scale', 13) ?> Periksa &amp;<br>Timbang</a><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'pesanan') ?>
</section>

<?php
$close = url_close(['periksa', 'berhasil', 'rincian']);

/* ---------- Modal Form Pemeriksaan ---------- */
if ($id = (int)get('periksa', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p && in_array($p['status_pesanan'], ['Menunggu', 'Diterima', 'Ditimbang'], true)):
    $biaya = q_all('SELECT * FROM biaya_tambahan ORDER BY tarif');
    $layananList = q_all('SELECT * FROM layanan WHERE status_aktif = 1 OR id_layanan = ? ORDER BY kategori DESC, harga_paket', [$p['id_layanan']]);
    $qty = [];
    foreach (detail_biaya($id) as $d) $qty[$d['id_biaya']] = (int)$d['jumlah'];
    $adaCatatan = $p['catatan_pemeriksaan'] && $p['catatan_pemeriksaan'] !== 'Baik';
    modal_start('Pemeriksaan & Penimbangan Pesanan', 'Catat hasil pemeriksaan kondisi pakaian dan penimbangan cucian.', 'scale', 'lg', $close); ?>
    <form id="form-periksa" method="post" data-maks="<?= (float)$p['berat_maks_kg'] ?>" data-harga="<?= (int)$p['harga_paket'] ?>" data-voucher="<?= $p['id_voucher'] ? 1 : 0 ?>" data-tarif-lebih="<?= (int)app('tarif_lebih_per_100g', 2000) ?>" data-toleransi="<?= (float)app('toleransi_lebih_kg', 1.0) ?>">
      <?= csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= $id ?>">
      <div class="modal-body">
        <div class="info-box pink mb-2">
          <span class="label flex gap-sm" style="font-size:12.5px"><?= icon('clipboard', 15) ?> INFORMASI PESANAN</span>
          <div class="grid g2" style="gap:6px 30px;margin-top:10px">
            <dl class="kv"><dt>ID Pesanan</dt><dd>: <?= e($p['kode_pesanan']) ?></dd><dt>Nama Pelanggan</dt><dd>: <?= e($p['nama_pelanggan']) ?></dd><dt>Nomor HP</dt><dd>: <?= e($p['no_hp']) ?></dd><dt>Catatan</dt><dd>: <?= e($p['catatan_persetujuan'] ?: '-') ?></dd></dl>
            <dl class="kv"><dt>Jenis Layanan</dt><dd>: <?= e($p['jenis_layanan']) ?></dd><dt>Paket</dt><dd>: <?= pill(ucfirst($p['kategori']), 'pink') ?></dd><dt>Sumber Pesanan</dt><dd>: <?= sumber_badge($p['kanal_pesanan']) ?></dd><dt>Tanggal Pesanan</dt><dd>: <?= e(tgl($p['tanggal_pesan'], true, false)) ?></dd></dl>
          </div>
        </div>
        <div class="grid g-main">
          <div>
            <div class="m-box" style="background:#fff;border-color:var(--pink-100)">
              <h4 class="flex gap-sm" style="color:var(--ink)"><?= icon('shirt', 17, 'pink') ?> Pemeriksaan Kondisi Pakaian</h4>
              <label>Kondisi Pakaian <span class="req">*</span></label>
              <div class="flex mb-2" style="gap:22px"><label class="check"><input type="radio" name="kondisi" value="baik" <?= $adaCatatan ? '' : 'checked' ?>> Baik</label><label class="check"><input type="radio" name="kondisi" value="catatan" <?= $adaCatatan ? 'checked' : '' ?>> Ada Catatan</label></div>
              <div data-show-when="kondisi=catatan"><label>Catatan Kondisi Pakaian</label><textarea name="catatan_pemeriksaan" placeholder="Terdapat noda pada beberapa pakaian."><?= e($adaCatatan ? $p['catatan_pemeriksaan'] : '') ?></textarea></div>
            </div>
            <div class="m-box" style="background:#fff;border-color:var(--pink-100)">
              <h4 class="flex gap-sm" style="color:var(--ink)"><?= icon('layers', 17, 'pink') ?> Jenis Layanan</h4>
              <select name="id_layanan" id="pilih-layanan" data-orig="<?= (int)$p['id_layanan'] ?>">
                <?php foreach ($layananList as $l): ?><option value="<?= $l['id_layanan'] ?>" data-harga="<?= (int)$l['harga_paket'] ?>" data-maks="<?= (float)$l['berat_maks_kg'] ?>" <?= selected($p['id_layanan'], $l['id_layanan']) ?>><?= e($l['jenis_layanan']) ?> · <?= ucfirst($l['kategori']) ?> — <?= rupiah($l['harga_paket']) ?>/paket<?= (int)$l['id_layanan'] === (int)$p['id_layanan'] ? ' (pilihan pelanggan)' : '' ?></option><?php endforeach; ?>
              </select>
              <div id="ganti-layanan" class="hidden mt-2">
                <div class="m-note" style="background:#FFFBEB;border-color:#FDE68A"><?= icon('alert', 15) ?><span>Jenis layanan hanya boleh diubah atas <b>permintaan atau persetujuan pelanggan</b>. Pelanggan akan menerima notifikasi perubahan ini.</span></div>
                <label class="check mt-1"><input type="checkbox" name="setuju_ganti" value="1"> Pelanggan telah menyetujui perubahan jenis layanan</label>
                <input type="text" name="catatan_ganti" class="mt-1" placeholder="Keterangan persetujuan (mis. disetujui via WhatsApp 14.20)">
              </div>
            </div>
            <div class="m-box" style="background:#fff;border-color:var(--pink-100)">
              <h4 class="flex gap-sm" style="color:var(--ink)"><?= icon('scale', 17, 'pink') ?> Hasil Penimbangan</h4>
              <div class="flex" style="align-items:flex-end">
                <div style="flex:1"><label>Berat Cucian Aktual <span class="req">*</span></label><div class="input-suffix"><input type="number" name="berat_kg" step="0.01" min="0.1" max="200" value="<?= e($p['berat_kg'] !== null ? (string)(float)$p['berat_kg'] : '') ?>" required autofocus><span>kg</span></div></div>
                <div class="info-box pink text-center" style="min-width:130px;padding:10px"><span class="label" style="font-size:10.5px">Jumlah Tabung</span><b class="pink" id="paket">-</b><small class="d-block amber" id="lebih-info" style="font-size:10.5px"></small></div>
              </div>
              <div class="m-note mt-2"><?= icon('info', 15) ?><span>Harga layanan berlaku untuk berat cucian maksimal <?= kg($p['berat_maks_kg']) ?> per paket. Jika berat &gt; <?= kg($p['berat_maks_kg']) ?>, akan dihitung sebagai paket tambahan.</span></div>
            </div>
            <div class="addon-grid">
              <?php foreach ($biaya as $b): ?>
                <div class="addon-card"><h4><?= icon(str_contains(strtolower($b['nama_biaya']), 'putih') ? 'shirt' : 'layers', 16, 'pink') ?> <span><?= e($b['nama_biaya']) ?></span></h4>
                  <div class="ac-row"><small><?= rupiah($b['tarif']) ?> / <?= e($b['satuan']) ?></small><span class="qty"><button type="button" data-step="-">−</button><input type="number" name="addon[<?= $b['id_biaya'] ?>]" value="<?= $qty[$b['id_biaya']] ?? 0 ?>" min="0" max="50" data-addon data-tarif="<?= (int)$b['tarif'] ?>"><button type="button" data-step="+">+</button></span></div></div>
              <?php endforeach; ?>
            </div>
          </div>
          <div>
            <div class="m-box" style="background:#fff;border-color:var(--pink-100)">
              <h4 class="flex gap-sm" style="color:var(--ink);border-bottom:1px solid var(--pink-100);padding-bottom:10px"><?= icon('clipboard', 17, 'pink') ?> Ringkasan Pemeriksaan</h4>
              <div class="sum-rows">
                <div><span>ID Pesanan</span><b>: <?= e($p['kode_pesanan']) ?></b></div>
                <div><span>Nama Pelanggan</span><b>: <?= e($p['nama_pelanggan']) ?></b></div>
                <div><span>Layanan</span><b>: <span id="sum-layanan"><?= e($p['jenis_layanan']) ?></span></b></div>
                <div><span>Paket</span><b>: <span class="pill pink" id="sum-kat"><?= ucfirst($p['kategori']) ?></span></b></div>
                <div><span>Berat Aktual</span><b>: <span id="sum-berat">-</span></b></div>
                <div><span>Jumlah Tabung</span><b>: <span id="sum-paket">-</span></b></div>
                <div><span>Kelebihan Berat</span><b>: <span id="sum-lebih">-</span></b></div>
                <?php foreach ($biaya as $b): ?><div><span><?= e($b['nama_biaya']) ?></span><b>: <span data-sum="addon[<?= $b['id_biaya'] ?>]">0 item</span></b></div><?php endforeach; ?>
                <?php if ($p['id_voucher']): ?><div><span>Voucher</span><b>: <?= pill('Cuci Gratis', 'green') ?></b></div><?php endif; ?>
              </div>
            </div>
            <div class="ready-box" id="ready-box">
              <span class="rb-ic" id="rb-ic"><?= icon('scale', 22) ?></span>
              <b id="rb-title">Menunggu Berat Timbangan</b>
              <div class="rb-total hidden" id="sum-total">Rp 0</div>
              <small id="rb-sub">Total biaya dihitung otomatis setelah berat cucian aktual dimasukkan.</small>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-foot right" style="border-top:1px solid var(--line);padding-top:18px;background:#FAFAFD"><a class="btn btn-outline-pink" href="<?= e($close) ?>">Batal</a><button class="btn btn-primary"><?= icon('save') ?> Simpan Hasil Pemeriksaan</button></div>
    </form>
<?php modal_end(); endif; endif;

/* ---------- Modal Berhasil ---------- */
if ($id = (int)get('berhasil', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p): modal_start('', '', '', 'md', $close); ?>
    <div class="success-box" style="padding-top:0">
      <?= basket_art() ?>
      <h3>Pemeriksaan Berhasil Disimpan</h3>
      <p class="muted">Hasil pemeriksaan dan penimbangan telah tercatat. Sistem siap menghitung rincian biaya pesanan.</p>
      <span class="pill pink" style="padding:8px 16px;font-size:12.5px;color:var(--ink)"><?= icon('clipboard', 14, 'pink') ?> <?= e($p['kode_pesanan']) ?> — <?= e($p['nama_pelanggan']) ?></span>
      <div class="flex mt-3" style="gap:12px"><a class="btn btn-cancel btn-lg" style="flex:1" href="<?= e($close) ?>">Kembali ke Daftar</a><a class="btn btn-primary btn-lg" style="flex:1" href="<?= e(url_with(['berhasil' => null, 'rincian' => $id])) ?>"><?= icon('receipt') ?> Lihat Rincian Biaya</a></div>
    </div>
<?php modal_end(); endif; endif;

/* ---------- Modal Rincian Biaya ---------- */
if ($id = (int)get('rincian', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p && $p['total_biaya'] !== null):
        modal_start($p['diskon'] > 0 ? 'Rincian Biaya Laundry' : 'Perhitungan Biaya Laundry', $p['diskon'] > 0 ? 'Rincian biaya pesanan setelah pemeriksaan dan penimbangan.' : 'Hitung dan verifikasi rincian biaya pesanan sebelum dikonfirmasi.', 'receipt', 'md', $close, 'tinted', true); ?>
    <div class="modal-body"><?= rincian_biaya_body($p, detail_biaya($id)) ?></div>
    <div class="modal-foot right"><a class="btn btn-primary btn-pill" href="<?= e($close) ?>">Tutup</a></div>
<?php modal_end(); endif; endif;
app_end();
