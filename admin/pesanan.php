<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');

/* ---------- Simpan pesanan langsung ---------- */
if (is_post() && input('aksi') === 'tambah') {
    csrf_check();
    try {
        require_once APP_ROOT . '/includes/akun.php';
        $idPel = (int)input('id_pelanggan');
        $nama = trim((string)input('nama_pelanggan')); $hp = trim((string)input('no_hp')); $alamat = trim((string)input('alamat')); $email = strtolower(trim((string)input('email')));
        $akunBaru = null;
        $pelPilih = $idPel ? q_row('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$idPel]) : null;
        if ($pelPilih) {
            // Pelanggan terdaftar: cukup dipilih, pesanan otomatis terhubung ke akunnya.
            if ((int)$pelPilih['status_aktif'] !== 1) throw new RuntimeException('Akun pelanggan ini nonaktif. Aktifkan kembali di Data Pelanggan sebelum membuat pesanan.');
            if ($alamat !== '' && !$pelPilih['alamat']) q('UPDATE pelanggan SET alamat = ? WHERE id_pelanggan = ?', [$alamat, $idPel]);
            if ($alamat === '') $alamat = (string)$pelPilih['alamat'];
        } else {
            // Pelanggan baru: dibuatkan akun dengan password sementara (revisi 1).
            if ($err = validasi_pelanggan($nama, $hp, $email)) throw new RuntimeException(implode(' ', $err));
            db()->beginTransaction();
            $akunBaru = buat_akun_pelanggan($nama, $hp, $email, $alamat, user_id());
            db()->commit();
            $idPel = $akunBaru['id_pelanggan'];
        }
        $l = q_row('SELECT * FROM layanan WHERE jenis_layanan = ? AND kategori = ? AND status_aktif = 1', [input('jenis'), input('kategori')]);
        if (!$l) throw new RuntimeException('Pilih jenis dan pilihan layanan.');
        $metode = input('metode');
        $antar = $metode === 'antar_sendiri' ? 'antar_sendiri' : 'antar_jemput';
        $catatan = trim(($metode === 'jemput_saja' ? '[Jemput saja] ' : ($metode === 'jemput_antar' ? '[Jemput & antar] ' : '')) . input('catatan'));
        $jarak = null;
        if ($antar === 'antar_jemput') {
            if ($alamat === '') throw new RuntimeException('Alamat wajib diisi untuk layanan jemput.');
            $geo = validasi_jarak_server($alamat);
            if (!$geo['ok']) throw new RuntimeException($geo['pesan']);
            if (!$geo['boleh']) throw new RuntimeException("Antar-jemput ditolak: jarak alamat ke outlet {$geo['jarak_km']} km (maksimal " . app('radius_maks_km') . ' km). Pilih "Antar Sendiri".');
            $jarak = (float)$geo['jarak_km'];
        }
        $idVoucher = (int)input('id_voucher', 0) ?: null;
        if ($idVoucher && !q_val("SELECT 1 FROM voucher WHERE id_voucher = ? AND id_pelanggan = ? AND status_voucher='tersedia'", [$idVoucher, $idPel])) $idVoucher = null;

        $id = buat_pesanan([
            'id_pelanggan' => $idPel, 'id_admin' => user_id(), 'id_layanan' => $l['id_layanan'], 'id_voucher' => $idVoucher, 'kanal' => 'langsung',
            'jenis_pengantaran' => $antar, 'alamat_jemput' => $antar === 'antar_jemput' ? $alamat : null, 'jarak_km' => $jarak,
            'status' => 'Diterima', 'catatan' => $catatan, 'addon' => [],
        ]);
        $tgl = input('tanggal');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && $tgl !== date('Y-m-d')) q('UPDATE pesanan SET tanggal_pesan = ? WHERE id_pesanan = ?', [$tgl . ' ' . date('H:i:s'), $id]);
        if ($akunBaru) tampilkan_info_akun_sekali($akunBaru, $nama, $email, $hp);
        clear_old();
        redirect('admin/pesanan.php?berhasil=' . $id);
    } catch (RuntimeException $e) {
        if (db()->inTransaction()) db()->rollBack();
        keep_old();
        flash('danger', $e->getMessage());
        redirect('admin/pesanan.php?tambah=1');
    }
}

/* ---------- Daftar ---------- */
$cari = get('q'); $fStatus = get('status'); $fKanal = get('kanal');
$where = ['1=1']; $params = [];
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
$grup = ['baru' => "('Menunggu')", 'proses' => "('Diterima','Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')", 'selesai' => "('Selesai')", 'diambil' => "('Diambil')", 'batal' => "('Dibatalkan')"];
if (isset($grup[$fStatus])) $where[] = 'p.status_pesanan IN ' . $grup[$fStatus];
if (in_array($fKanal, ['online', 'langsung'], true)) { $where[] = 'p.kanal_pesanan = ?'; $params[] = $fKanal; }
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY p.id_pesanan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$today = date('Y-m-d');
$kHari = (int)q_val('SELECT COUNT(*) FROM pesanan WHERE LEFT(tanggal_pesan,10) = ?', [$today]);
$kBaru = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Menunggu','Diterima')");
$kProses = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('Ditimbang','Dicuci','Dikeringkan','Disetrika','Packing')");
$kSelesai = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'");

app_start('Data Pesanan', 'pesanan');
page_head('Data Pesanan', 'Kelola pesanan laundry yang masuk secara online maupun langsung.',
    '<a class="btn btn-primary btn-pill" href="' . e(url_with(['tambah' => 1])) . '">' . icon('plus-circle') . ' Tambah Pesanan</a>'); ?>

<div class="kpi-row">
  <?= kpi('Total Pesanan Hari Ini', (string)$kHari, 'Pesanan', 'bag', 'pink', 'Semua pesanan masuk aktif', 'green') ?>
  <?= kpi('Pesanan Baru', (string)$kBaru, 'Pesanan', 'sparkles', 'blue', 'Perlu timbang &amp; periksa', 'blue') ?>
  <?= kpi('Sedang Diproses', (string)$kProses, 'Pesanan', 'clock', 'amber', 'Antrean cuci &amp; setrika', 'amber') ?>
  <?= kpi('Pesanan Selesai', (string)$kSelesai, 'Pesanan', 'check-circle', 'green', 'Siap diambil / diantar', 'green') ?>
</div>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan..."></div>
  <select name="status" onchange="this.form.submit()"><option value="">Semua Status</option><?php foreach (['baru' => 'Baru', 'proses' => 'Diproses', 'selesai' => 'Selesai', 'diambil' => 'Diambil', 'batal' => 'Dibatalkan'] as $k => $v): ?><option value="<?= $k ?>" <?= selected($fStatus, $k) ?>><?= $v ?></option><?php endforeach; ?></select>
  <select name="kanal" onchange="this.form.submit()"><option value="">Semua Sumber</option><option value="online" <?= selected($fKanal, 'online') ?>>Online</option><option value="langsung" <?= selected($fKanal, 'langsung') ?>>Langsung</option></select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Seluruh Pesanan', 'Informasi pesanan pelanggan yang tercatat dalam sistem.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pesanan</th><th>Nama Pelanggan</th><th>Tanggal Pesanan</th><th>Jenis Layanan</th><th class="text-center">Sumber Pesanan</th><th class="text-center">Status Pesanan</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada pesanan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr><td class="id-pink">#<?= e($r['kode_pesanan']) ?></td><td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b></td><td class="muted"><?= e(tgl($r['tanggal_pesan'], false)) ?></td>
          <td><?= e($r['jenis_layanan']) ?><?= layanan_sub($r) ?></td><td class="text-center"><?= sumber_badge($r['kanal_pesanan']) ?></td><td class="text-center"><?= pill_status($r['status_pesanan']) ?></td>
          <td class="text-center"><a class="btn-detail soft" href="<?= e(url_with(['lihat' => $r['id_pesanan']])) ?>">Lihat<br>Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'pesanan') ?>
</section>

<?php
$close = url_close(['lihat', 'tambah', 'berhasil']);

/* ---------- Modal Detail Pesanan ---------- */
if ($id = (int)get('lihat', '0')):
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
    if ($p): modal_start('Detail Pesanan', '', 'bag', 'md', $close); ?>
    <div class="modal-body"><div class="info-quad">
      <div><h5><?= icon('user', 16) ?> Informasi Pesanan</h5>
        <div class="iq-stack">ID Pesanan<b><?= e($p['kode_pesanan']) ?></b></div>
        <div class="iq-stack">Tanggal<b><?= e(tgl($p['tanggal_pesan'])) ?></b></div>
        <div class="iq-row"><span>Sumber</span><?= sumber_badge($p['kanal_pesanan']) ?></div>
        <div class="iq-row"><span>Status</span><?= pill_status($p['status_pesanan'], true) ?></div></div>
      <div><h5><?= icon('shirt', 16) ?> Informasi Layanan</h5>
        <div class="iq-stack">Layanan<b><?= e($p['jenis_layanan']) ?></b></div>
        <div class="iq-row"><span>Pilihan</span><?= pill(ucfirst($p['kategori']), 'pink') ?></div>
        <div class="iq-stack">Metode<b><?= e(label_pengantaran($p['jenis_pengantaran'])) ?></b></div>
        <div class="iq-stack">Alamat<b><?= e($p['alamat_jemput'] ?: '-') ?><?= $p['jarak_km'] !== null ? ' <span class="green">(' . rtrim(rtrim(number_format((float)$p['jarak_km'], 2, ',', ''), '0'), ',') . ' km)</span>' : '' ?></b></div></div>
      <div><h5><?= icon('user', 16) ?> Informasi Pelanggan</h5>
        <div class="iq-stack">Nama<b><?= e($p['nama_pelanggan']) ?></b></div>
        <div class="iq-stack">Nomor HP<b class="mono"><?= e($p['no_hp']) ?></b></div>
        <div class="iq-stack">Catatan<b><?= e($p['catatan_persetujuan'] ?: '-') ?></b></div></div>
      <div><h5><?= icon('receipt', 16) ?> Informasi Biaya</h5>
        <div class="iq-stack">Total Biaya :</div>
        <?php if ($p['total_biaya'] === null): ?><div class="m-box pink text-center pink" style="font-size:12.5px">Menunggu Pemeriksaan dan Penimbangan</div>
        <?php else: ?><div class="m-box pink text-center"><b class="pink" style="font-size:20px"><?= rupiah($p['total_biaya']) ?></b><br><?= pill_bayar(status_bayar(bayar_dari_row($p), $p)) ?></div><?php endif; ?></div>
    </div></div>
    <div class="modal-foot" style="border-top:1px solid var(--line);padding-top:18px">
      <a class="btn btn-cancel btn-lg" href="<?= e($close) ?>">Tutup</a>
      <a class="btn btn-light btn-lg" href="<?= e(url('nota.php?id=' . $id)) ?>"><?= icon('download') ?> Nota PDF</a>
      <?php if (in_array($p['status_pesanan'], ['Menunggu', 'Diterima'], true)): ?>
        <a class="btn btn-primary btn-lg" style="flex:1" href="<?= url('admin/pemeriksaan.php?periksa=' . $id) ?>">Lanjut Pemeriksaan &amp; Penimbangan <?= icon('arrow-right') ?></a>
      <?php elseif ($p['total_biaya'] !== null): ?>
        <a class="btn btn-primary btn-lg" style="flex:1" href="<?= url('admin/pemeriksaan.php?rincian=' . $id) ?>"><?= icon('receipt') ?> Lihat Rincian Biaya</a>
      <?php endif; ?>
    </div>
<?php modal_end(); endif; endif;

/* ---------- Modal Pesanan Berhasil ---------- */
if ($id = (int)get('berhasil', '0')): modal_start('', '', '', 'sm', $close); ?>
    <div class="success-box" style="padding-top:0">
      <?= burst() ?>
      <h3>Pesanan Berhasil<br>Ditambahkan!</h3>
      <p>Pesanan telah tercatat dan terhubung ke akun pelanggan. Lanjutkan ke pemeriksaan dan penimbangan untuk menentukan biaya laundry.</p>
      <?php require_once APP_ROOT . '/includes/akun.php'; if ($ak = ambil_info_akun()): ?>
        <div class="m-sec navy mt-2" style="justify-content:center"><?= icon('user-plus', 16, 'pink') ?> Akun Pelanggan Baru</div>
        <?= kotak_info_akun($ak) ?>
      <?php endif; ?>
      <a class="btn btn-primary btn-lg btn-block mt-2" href="<?= url('admin/pemeriksaan.php?periksa=' . $id) ?>">Lanjut Pemeriksaan &amp; Penimbangan <?= icon('arrow-right') ?></a>
      <a class="btn btn-cancel btn-lg btn-block mt-1" href="<?= e($close) ?>">Kembali ke Data Pesanan</a>
    </div>
<?php modal_end(); endif;

/* ---------- Modal Tambah Pesanan ---------- */
if (get('tambah')):
    $pelanggan = q_all("SELECT pl.id_pelanggan id, pl.nama_pelanggan nama, pl.no_hp hp, COALESCE(pl.alamat,'') alamat, COALESCE(u.email,'') email, COALESCE(l.total_pencucian,0) stempel,
        (SELECT id_voucher FROM voucher v WHERE v.id_pelanggan = pl.id_pelanggan AND v.status_voucher='tersedia' ORDER BY id_voucher LIMIT 1) voucher
        FROM pelanggan pl LEFT JOIN users u ON u.id_user = pl.id_user LEFT JOIN loyalitas_pelanggan l ON l.id_pelanggan = pl.id_pelanggan
        WHERE pl.status_aktif = 1 ORDER BY pl.nama_pelanggan");
    $jenisList = q_all("SELECT jenis_layanan FROM layanan WHERE status_aktif = 1 GROUP BY jenis_layanan ORDER BY MIN(harga_paket)");
    $jenisList = array_values(array_unique(array_column($jenisList, 'jenis_layanan')));
    modal_start('Tambah Pesanan', "Catat pesanan pelanggan yang datang langsung ke Regar's Laundry.", 'plus', 'xl', $close); ?>
    <form method="post" id="form-tambah" data-validate novalidate data-pelanggan='<?= e(json_encode($pelanggan)) ?>' data-target="<?= (int)app('target_stempel') ?>" data-ic="<?= e(icon('ticket', 18)) ?>">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah"><input type="hidden" name="id_pelanggan" value="<?= e(old('id_pelanggan')) ?>">
      <div class="modal-body"><div class="grid g-main">
        <div>
          <div class="m-sec navy"><?= icon('user', 18, 'pink') ?> Informasi Pelanggan</div>
          <label>Cari Pelanggan Terdaftar</label>
          <div class="flex mb-2"><div class="input-icon" style="flex:1"><?= icon('search', 16) ?><input type="search" id="cari-pel" list="dl-pel" placeholder="Ketik nama atau nomor HP..." autocomplete="off"></div>
            <button type="button" class="btn btn-outline-pink btn-pill btn-sm" id="pel-baru">+ Tambah Baru</button></div>
          <datalist id="dl-pel"><?php foreach ($pelanggan as $pl): ?><option value="<?= e($pl['nama'] . ' · ' . $pl['hp']) ?>"><?php endforeach; ?></datalist>
          <div class="form-grid">
            <div class="form-group"><label>Nama Pelanggan <span class="req">*</span></label><input type="text" name="nama_pelanggan" value="<?= e(old('nama_pelanggan')) ?>" minlength="3" required></div>
            <div class="form-group"><label>Nomor HP/WhatsApp <span class="req">*</span></label><input type="tel" inputmode="tel" pattern="[0-9+ -]{10,17}" name="no_hp" value="<?= e(old('no_hp')) ?>" placeholder="08xxxxxxxxxx" required></div>
          </div>
          <div class="form-group" id="grp-email"><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= e(old('email')) ?>" placeholder="nama@email.com" required>
            <div class="form-hint" id="pel-info">Pelanggan baru otomatis dibuatkan akun dengan password sementara.</div></div>
          <div class="form-group"><label>Alamat</label><input type="text" name="alamat" value="<?= e(old('alamat')) ?>"></div>

          <div class="m-sec navy mt-3"><?= icon('file', 18, 'pink') ?> Informasi Pesanan</div>
          <div class="form-grid">
            <div class="form-group"><label>Tanggal Pesanan <span class="req">*</span></label><input type="date" name="tanggal" value="<?= e(old('tanggal', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group"><label>Sumber Pesanan</label><input type="text" value="Langsung" readonly style="background:#F1F3F8"></div>
            <div class="form-group"><label>Jenis Layanan <span class="req">*</span></label><select name="jenis" required><?php foreach ($jenisList as $j): ?><option <?= selected(old('jenis'), $j) ?>><?= e($j) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Pilihan Layanan <span class="req">*</span></label><div class="flex" style="height:44px"><label class="check"><input type="radio" name="kategori" value="reguler" <?= checked(old('kategori', 'reguler'), 'reguler') ?>> Reguler</label><label class="check"><input type="radio" name="kategori" value="ekspres" <?= checked(old('kategori'), 'ekspres') ?>> Ekspres</label></div></div>
          </div>

          <div class="m-sec navy mt-2"><?= icon('truck', 18, 'pink') ?> Metode Pengantaran</div>
          <div class="flex wrap mb-2" style="gap:22px"><?php foreach (['antar_sendiri' => 'Antar Sendiri', 'jemput_saja' => 'Jemput Saja', 'jemput_antar' => 'Jemput dan Antar'] as $k => $v): ?><label class="check"><input type="radio" name="metode" value="<?= $k ?>" <?= checked(old('metode', 'antar_sendiri'), $k) ?>> <?= $v ?></label><?php endforeach; ?></div>
          <div data-show-when="metode=jemput_saja|jemput_antar" class="mb-2"><div class="geo-box" data-geo data-input="alamat" data-api="<?= e(url('api/jarak.php')) ?>" data-radius="<?= (float)app('radius_maks_km') ?>"><div class="geo-status" data-geo-status><span class="gs-ic"><?= icon('map-pin', 16) ?></span><div><b>Isi alamat pelanggan untuk cek radius otomatis</b><small>Layanan jemput hanya untuk alamat dalam radius <?= (float)app('radius_maks_km') ?> KM dari outlet.</small></div></div></div></div>

          <div class="m-sec navy mt-2"><?= icon('ticket', 18, 'pink') ?> Pilih Voucher Pelanggan</div>
          <p class="muted" style="font-size:11.5px">Pilih salah satu voucher yang tersedia untuk pesanan ini.</p>
          <div id="voucher-box"></div>

          <div class="m-sec navy mt-2"><?= icon('edit', 18, 'pink') ?> Catatan Tambahan</div>
          <textarea name="catatan" rows="2" placeholder="Masukkan catatan pelanggan jika ada..."><?= e(old('catatan')) ?></textarea>
        </div>
        <aside class="m-box pink" style="padding:22px;align-self:stretch;display:flex;flex-direction:column">
          <div class="m-sec navy" style="font-size:16px"><?= icon('book', 18, 'pink') ?> Ringkasan Pesanan</div>
          <div class="iq-stack mt-1">Nama Pelanggan<b id="rs-nama">-</b></div>
          <div class="iq-stack">Jenis Layanan<b id="rs-jenis">-</b></div>
          <div class="iq-row"><span>Pilihan Layanan</span><span class="pill pink" id="rs-kat">Reguler</span></div>
          <div class="iq-row"><span>Sumber Pesanan</span><b>Langsung</b></div>
          <div class="iq-stack">Metode Pengantaran<b id="rs-metode">-</b></div>
          <div class="iq-stack">Voucher</div><div id="rs-voucher"><span class="muted" style="font-size:12px">Tidak ada voucher</span></div>
          <p class="pink mt-3" style="margin-top:auto;font-size:11.5px;font-style:italic">* Estimasi berat dan harga final akan dihitung pada tahap pemeriksaan.</p>
        </aside>
      </div></div>
      <div class="modal-foot right" style="border-top:1px solid var(--line);padding-top:18px"><a class="btn btn-cancel btn-pill" href="<?= e($close) ?>">Batal</a><button class="btn btn-primary btn-pill"><?= icon('download') ?> Simpan Pesanan</button></div>
    </form>
<?php modal_end(); endif;
clear_old();
app_end();
