<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/includes/qris.php';
require_login('admin');

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    $id = (int)input('id_pesanan');
    $next = 'admin/pembayaran.php';
    try { dengan_kunci_bayar($id, function () use ($aksi, $id, &$next) {
        db()->beginTransaction();
        // Kunci baris pesanan agar pembayaran tidak tercatat ganda bila dua aksi terjadi bersamaan.
        q('SELECT id_pesanan FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$id]);
        $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]);
        if (!$p) throw new RuntimeException('Pesanan tidak ditemukan.');
        $qrisAktif = ($g = qris_data($id)) && $g['status_gateway'] === 'menunggu';
        if ($qrisAktif && in_array($aksi, ['verifikasi', 'tolak'], true)) throw new RuntimeException('Pembayaran QRIS/Virtual Account diverifikasi otomatis oleh payment gateway.');
        if ($aksi === 'tunai') {
            if ($p['total_biaya'] === null) throw new RuntimeException('Pesanan belum ditimbang.');
            if ($p['status_pembayaran'] === 'terverifikasi') throw new RuntimeException('Pesanan sudah lunas.');
            if ($qrisAktif) throw new RuntimeException('Pelanggan masih memiliki pembayaran otomatis (QRIS/Virtual Account) yang aktif untuk tagihan ini. Tunggu kedaluwarsa atau minta pelanggan membatalkannya agar pembayaran tidak tercatat ganda.');
            if ($p['id_pembayaran']) {
                q("UPDATE pembayaran SET tanggal_bayar = ?, metode_pembayaran = 'tunai', jumlah_bayar = ?, status_pembayaran = 'terverifikasi', bukti_pembayaran = NULL, gateway = NULL, lingkungan = NULL, uji = 0, gateway_order_id = NULL, gateway_transaksi_id = NULL, status_gateway = NULL, qris_string = NULL, qris_url = NULL, va_bank = NULL, va_number = NULL, va_biller = NULL, kedaluwarsa_at = NULL, status_dicek_at = NULL, alasan_tolak = NULL, dibayar_at = ? WHERE id_pembayaran = ?", [now_str(), $p['total_biaya'], now_str(), $p['id_pembayaran']]);
            } else {
                q("INSERT INTO pembayaran (id_pesanan, tanggal_bayar, metode_pembayaran, jumlah_bayar, status_pembayaran, dibayar_at) VALUES (?,?, 'tunai', ?, 'terverifikasi', ?)", [$id, now_str(), $p['total_biaya'], now_str()]);
            }
            if (q_val("SELECT 1 FROM percobaan_pembayaran WHERE id_pesanan = ? AND gateway IS NULL AND status = 'menunggu'", [$id])) tutup_percobaan_manual($id, 'ditolak', 'Diganti pembayaran tunai di kasir.');
            catat_percobaan_manual($id, 'tunai', (int)$p['total_biaya'], 'berhasil', 'Dicatat kasir.');
            kirim_notifikasi((int)$p['id_pelanggan'], $id, 'Pembayaran lunas', "Pembayaran tunai {$p['kode_pesanan']} sebesar " . rupiah($p['total_biaya']) . ' telah diterima kasir.');
            flash('success', "Pembayaran tunai {$p['kode_pesanan']} berhasil disimpan (Lunas).");
            $next .= '?detail=' . $id;
        } elseif ($aksi === 'verifikasi') {
            if ($p['status_pembayaran'] !== 'menunggu') throw new RuntimeException('Tidak ada bukti yang menunggu verifikasi.');
            if ($qrisAktif) throw new RuntimeException('Pembayaran QRIS/Virtual Account diverifikasi otomatis oleh payment gateway.');
            q("UPDATE pembayaran SET status_pembayaran = 'terverifikasi', dibayar_at = ?, alasan_tolak = NULL WHERE id_pembayaran = ?", [now_str(), $p['id_pembayaran']]);
            tutup_percobaan_manual($id, 'berhasil', 'Diverifikasi admin.');
            kirim_notifikasi((int)$p['id_pelanggan'], $id, 'Pembayaran diverifikasi', "Pembayaran {$p['kode_pesanan']} via " . label_metode($p['metode_pembayaran']) . ' sebesar ' . rupiah($p['jumlah_bayar']) . ' telah lunas diverifikasi.');
            flash('success', "Pembayaran {$p['kode_pesanan']} diverifikasi & ditandai lunas.");
            $next .= '?detail=' . $id;
        } elseif ($aksi === 'tolak') {
            if ($p['status_pembayaran'] !== 'menunggu') throw new RuntimeException('Tidak ada bukti yang menunggu verifikasi.');
            if ($qrisAktif) throw new RuntimeException('Pembayaran QRIS/Virtual Account diverifikasi otomatis oleh payment gateway.');
            $alasan = input('alasan') === 'lainnya' ? (input('alasan_lain') ?: 'Alasan lainnya') : (string)input('alasan');
            if ($alasan === '') throw new RuntimeException('Pilih alasan penolakan.');
            q("UPDATE pembayaran SET status_pembayaran = 'ditolak', alasan_tolak = ? WHERE id_pembayaran = ?", [mb_substr($alasan, 0, 300), $p['id_pembayaran']]);
            tutup_percobaan_manual($id, 'ditolak', mb_substr($alasan, 0, 300));
            kirim_notifikasi((int)$p['id_pelanggan'], $id, 'Bukti pembayaran ditolak', "Bukti pembayaran {$p['kode_pesanan']} ditolak: $alasan. Silakan unggah ulang bukti yang benar.");
            flash('warning', "Bukti pembayaran {$p['kode_pesanan']} ditolak. Pelanggan sudah dinotifikasi.");
        }
        db()->commit();
    }); } catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); flash('danger', $e->getMessage()); }
    redirect($next);
}

$f = get('status'); $metode = get('metode'); $cari = get('q');
$where = ['p.total_biaya IS NOT NULL', "p.status_pesanan <> 'Dibatalkan'"]; $params = [];
if ($f === 'menunggu') $where[] = "b.status_pembayaran = 'menunggu'";
elseif ($f === 'lunas') $where[] = "b.status_pembayaran = 'terverifikasi'";
elseif ($f === 'belum') $where[] = 'b.id_pembayaran IS NULL';
elseif ($f === 'ditolak') $where[] = "b.status_pembayaran = 'ditolak'";
if (in_array($metode, ['tunai', 'transfer', 'qris'], true)) { $where[] = 'b.metode_pembayaran = ?'; $params[] = $metode; }
if ($cari !== '') { $where[] = '(p.kode_pesanan LIKE ? OR pl.nama_pelanggan LIKE ?)'; array_push($params, "%$cari%", "%$cari%"); }
$w = 'WHERE ' . implode(' AND ', $where);
$total = (int)q_val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) LEFT JOIN pembayaran b USING (id_pesanan) $w", $params);
$pg = paginate($total, 10);
$rows = q_all(sql_pesanan() . " $w ORDER BY FIELD(COALESCE(b.status_pembayaran,'belum'),'menunggu','belum','ditolak','terverifikasi'), p.id_pesanan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

app_start('Pembayaran & Transaksi', 'bayar');
page_head('Pembayaran & Transaksi', 'Kelola transaksi pembayaran dan pantau status pembayaran setiap pesanan laundry.'); ?>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan..."></div>
  <select name="status" onchange="this.form.submit()"><option value="">Status Pembayaran</option><?php foreach (['menunggu' => 'Menunggu Verifikasi', 'belum' => 'Belum Lunas', 'ditolak' => 'Bukti Ditolak', 'lunas' => 'Lunas'] as $k => $v): ?><option value="<?= $k ?>" <?= selected($f, $k) ?>><?= $v ?></option><?php endforeach; ?></select>
  <select name="metode" onchange="this.form.submit()"><option value="">Metode Pembayaran</option><option value="tunai" <?= selected($metode, 'tunai') ?>>Tunai</option><option value="transfer" <?= selected($metode, 'transfer') ?>>Transfer Bank</option><option value="qris" <?= selected($metode, 'qris') ?>>QRIS</option></select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Transaksi Pembayaran', 'Daftar transaksi laundry beserta rincian tagihan, metode pembayaran, dan status pembayaran.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th class="text-center">ID Pesanan</th><th>Nama Pelanggan</th><th class="text-center">Metode Pembayaran</th><th class="text-center">Total Tagihan</th><th class="text-center">Status Pembayaran</th><th>Tanggal Tagihan</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data pembayaran.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): $sb = status_bayar(bayar_dari_row($r), $r); ?>
        <tr><td class="text-center"><span class="id-pill"><?= e($r['kode_pesanan']) ?></span></td><td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b><small><?= e($r['no_hp']) ?></small></td>
          <td class="text-center"><?= metode_badge($r['metode_pembayaran'], $r) ?></td><td class="text-center"><b class="pink mono"><?= rupiah($r['total_biaya']) ?></b></td>
          <td class="text-center"><?= pill_bayar($sb) ?></td><td><?= e(tgl($r['tanggal_bayar'] ?: $r['tanggal_pesan'], false)) ?><small><?= e(jam($r['tanggal_bayar'] ?: $r['tanggal_pesan'])) ?></small></td>
          <td class="text-center">
            <?php if ($sb === 'Menunggu Verifikasi' && !empty($r['gateway'])): ?><span class="btn-ghost-sm"><?= icon($r['metode_pembayaran'] === 'qris' ? 'qr' : 'bank', 13) ?> <?= $r['metode_pembayaran'] === 'qris' ? 'QRIS' : 'VA' ?> Otomatis</span><small class="muted" style="display:block;font-size:11px;margin-top:4px">Menunggu pembayaran pelanggan</small>
            <?php elseif ($sb === 'Menunggu Verifikasi'): ?><a class="btn-pink-sm" href="<?= e(url_with(['verifikasi' => $r['id_pesanan']])) ?>"><?= icon('check-circle', 13) ?> <?= $r['metode_pembayaran'] === 'tunai' ? 'Konfirmasi Tunai' : 'Verifikasi Bukti' ?></a>
            <?php elseif ($sb === 'Lunas' || $sb === 'Ditolak'): ?><a class="btn-detail" href="<?= e(url_with(['detail' => $r['id_pesanan']])) ?>"><?= icon('eye', 13) ?> Lihat Detail</a>
            <?php elseif ($r['kanal_pesanan'] === 'online'): ?><span class="btn-ghost-sm"><?= icon('clock', 13) ?> Menunggu Bukti</span><a class="muted" style="display:block;font-size:11px;margin-top:4px" href="<?= e(url_with(['tunai' => $r['id_pesanan']])) ?>">Bayar tunai di kasir?</a>
            <?php else: ?><a class="btn-navy-sm" href="<?= e(url_with(['tunai' => $r['id_pesanan']])) ?>"><?= icon('cash', 13) ?> Catat Pembayaran</a><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'transaksi') ?>
</section>

<?php
$close = url_close(['tunai', 'verifikasi', 'tolak', 'detail', 'struk']);
$get = fn($k) => ($id = (int)get($k, '0')) ? q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$id]) : null;

/* ---------- Catat Pembayaran Tunai ---------- */
if ($p = $get('tunai')): modal_start('Catat Pembayaran Tunai', 'Catat pembayaran tunai yang telah diterima dari pelanggan.', 'cash', 'sm', $close); ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="tunai"><input type="hidden" name="id_pesanan" value="<?= $p['id_pesanan'] ?>">
    <div class="modal-body"><div class="m-box">
      <div class="m-row"><span>ID Pesanan:</span><b><?= e($p['kode_pesanan']) ?></b></div><div class="m-row"><span>Nama Pelanggan:</span><b><?= e($p['nama_pelanggan']) ?></b></div>
      <div class="m-row"><span>Jenis Layanan:</span><b><?= e($p['jenis_layanan']) ?></b></div><div class="m-row"><span>Berat Aktual:</span><b><?= kg($p['berat_kg']) ?></b></div>
      <div class="m-row"><span>Total Tagihan:</span><b class="pink" style="font-size:18px"><?= rupiah($p['total_biaya']) ?></b></div><div class="m-row"><span>Metode Pembayaran:</span><span class="pill pink">Tunai (di Outlet)</span></div>
    </div><div class="m-note"><?= icon('info', 15) ?><span>Pastikan uang tunai telah diterima sebelum menyimpan pembayaran.</span></div></div>
    <div class="modal-foot split"><a class="btn btn-outline-pink" href="<?= e($close) ?>">Batal</a><button class="btn btn-primary"><?= icon('check-circle') ?> Simpan Pembayaran</button></div>
  </form>
<?php modal_end(); endif;

/* ---------- Verifikasi Bukti ---------- */
if ($p = $get('verifikasi')):
    $bukti = $p['bukti_pembayaran'] && str_starts_with($p['bukti_pembayaran'], 'uploads/') ? $p['bukti_pembayaran'] : null;
    $ukuran = $bukti && is_file(APP_ROOT . '/' . $bukti) ? round(filesize(APP_ROOT . '/' . $bukti) / 1024) . ' KB' : '';
    modal_start('Verifikasi Bukti Pembayaran', 'Periksa bukti pembayaran pelanggan sebelum memperbarui status transaksi.', 'cash', 'sm', $close); ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="verifikasi"><input type="hidden" name="id_pesanan" value="<?= $p['id_pesanan'] ?>">
    <div class="modal-body">
      <div class="m-sec"><?= icon('receipt', 16) ?> Informasi Transaksi</div>
      <div class="m-box"><div class="m-row"><span>ID Pesanan:</span><b><?= e($p['kode_pesanan']) ?></b></div><div class="m-row"><span>Nama Pelanggan:</span><b><?= e($p['nama_pelanggan']) ?></b></div>
        <div class="m-row"><span>Metode Pembayaran:</span><b><?= e(metode_lengkap($p)) ?></b></div><div class="m-row"><span>Total Tagihan:</span><b class="pink" style="font-size:16px"><?= rupiah($p['total_biaya']) ?></b></div>
        <div class="m-row"><span>Tanggal Unggah Bukti:</span><b><?= e(tgl($p['tanggal_bayar'], true, false)) ?> WIB</b></div><div class="m-row"><span>Status:</span><?= pill('Menunggu Verifikasi', 'amber', 'clock') ?></div></div>
      <?php if ($p['metode_pembayaran'] === 'tunai'): ?>
      <div class="m-note" style="background:#ECFDF5;border-color:#A7F3D0"><?= icon('cash', 15) ?><span>Pelanggan memilih <b>bayar tunai</b>. Konfirmasi setelah uang <?= rupiah($p['total_biaya']) ?> diterima di kasir/kurir.</span></div>
      <?php else: ?>
      <div class="m-sec"><?= icon('image', 16) ?> Bukti Pembayaran</div>
      <div class="bukti-card">
        <?php if ($bukti && !str_ends_with($bukti, '.pdf')): ?><a href="<?= url($bukti) ?>" target="_blank"><img src="<?= url($bukti) ?>" alt="Bukti pembayaran"></a>
        <?php else: ?><span class="stat-ic tone-pink" style="width:80px;height:80px"><?= icon('file', 34) ?></span><?php endif; ?>
        <div><b style="color:var(--ink);word-break:break-all"><?= e($bukti ? basename($bukti) : 'Tidak ada file') ?></b><br><small class="muted"><?= e($ukuran) ?></small><br>
          <?php if ($bukti): ?><a class="btn-detail mt-1" href="<?= url($bukti) ?>" target="_blank"><?= icon('zoom', 14) ?> Perbesar Bukti</a><?php endif; ?></div>
      </div>
      <?php endif; ?>
      <div class="m-note"><?= icon('info', 15) ?><span>Pastikan nominal pembayaran sesuai dengan tagihan dan dana telah diterima sebelum menyetujui pembayaran.</span></div>
    </div>
    <div class="modal-foot split"><a class="btn btn-outline-pink" href="<?= e(url_with(['verifikasi' => null, 'tolak' => $p['id_pesanan']])) ?>"><?= icon('x') ?> Tolak Bukti</a><button class="btn btn-primary"><?= icon('check-circle') ?> Verifikasi &amp; Tandai Lunas</button></div>
  </form>
<?php modal_end(); endif;

/* ---------- Tolak Bukti ---------- */
if ($p = $get('tolak')): modal_start('Tolak Bukti Pembayaran', 'Berikan alasan penolakan agar pelanggan dapat memperbaiki bukti pembayaran.', 'x', 'sm', $close); ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="tolak"><input type="hidden" name="id_pesanan" value="<?= $p['id_pesanan'] ?>">
    <div class="modal-body" style="padding-top:30px;padding-bottom:30px">
      <?php foreach (['Nominal tidak sesuai', 'Bukti tidak jelas', 'Pembayaran belum diterima'] as $i => $a): ?><label class="radio-card"><input type="radio" name="alasan" value="<?= e($a) ?>" <?= $i === 0 ? 'checked' : '' ?>> <?= e($a) ?></label><?php endforeach; ?>
      <label class="radio-card"><input type="radio" name="alasan" value="lainnya"> Alasan lainnya</label>
      <div data-show-when="alasan=lainnya"><textarea name="alasan_lain" rows="2" placeholder="Tuliskan alasan penolakan..."></textarea></div>
    </div>
    <div class="modal-foot split"><a class="btn btn-outline-pink" href="<?= e(url_with(['tolak' => null, 'verifikasi' => $p['id_pesanan']])) ?>">Batal</a><button class="btn btn-primary"><?= icon('send') ?> Kirim Penolakan</button></div>
  </form>
<?php modal_end(); endif;

/* ---------- Detail Transaksi ---------- */
if ($p = $get('detail')):
    $detail = detail_biaya((int)$p['id_pesanan']);
    $rb = berat_pesanan($p); $paket = $rb['tabung'];
    $sb = status_bayar(bayar_dari_row($p), $p);
    $gw = q_row('SELECT gateway, lingkungan, uji, gateway_order_id, gateway_transaksi_id, status_gateway, alasan_tolak, va_bank, va_number, va_biller FROM pembayaran WHERE id_pesanan = ?', [$p['id_pesanan']]);
    $riwayat = riwayat_percobaan((int)$p['id_pesanan']);
    modal_start('Detail Transaksi', 'Informasi lengkap transaksi pembayaran.', 'file', 'md', $close); ?>
  <div class="modal-body">
    <div class="m-sec"><?= icon('receipt', 16) ?> Informasi Transaksi</div>
    <div class="m-box"><div class="m-row"><span>ID Transaksi</span><b><?= kode_trx($p['id_pesanan']) ?></b></div><div class="m-row"><span>ID Pesanan</span><b><?= e($p['kode_pesanan']) ?></b></div>
      <div class="m-row"><span>Nama Pelanggan</span><b><?= e($p['nama_pelanggan']) ?></b></div><div class="m-row"><span>Tanggal Pembayaran</span><b><?= e(tgl($p['tanggal_bayar'])) ?> WIB</b></div>
      <div class="m-row"><span>Metode Pembayaran</span><b><?= e($p['metode_pembayaran'] ? strtoupper(metode_lengkap($p)) : '-') ?></b></div><div class="m-row"><span>Status Pembayaran</span><?= pill_bayar($sb) ?></div>
      <?php if ($gw && $gw['gateway']): [$gl, $gc] = label_status_gateway($gw['status_gateway']); ?>
        <div class="m-row"><span>Status <?= $p['metode_pembayaran'] === 'qris' ? 'QRIS' : 'Virtual Account' ?> (<?= e(ucfirst($gw['gateway'])) ?>)</span><span><?= pill($gl, $gc) ?><?= $gw['uji'] ? ' ' . pill($gw['lingkungan'] === 'sandbox' ? 'Sandbox' : 'Simulasi', 'gray') : '' ?></span></div>
        <?php if ($gw['uji']): ?><div class="m-row"><span>Catatan</span><b class="amber">Transaksi uji — tidak dihitung pendapatan</b></div><?php endif; ?>
        <?php if ($gw['va_number']): ?><div class="m-row"><span><?= $gw['va_biller'] ? 'Biller / Bill Key' : 'Nomor Virtual Account' ?></span><b class="mono"><?= e(($gw['va_biller'] ? $gw['va_biller'] . ' / ' : '') . $gw['va_number']) ?></b></div><?php endif; ?>
        <div class="m-row"><span>ID Transaksi Gateway</span><b class="mono"><?= e($gw['gateway_transaksi_id']) ?></b></div>
        <div class="m-row"><span>Order ID Gateway</span><b class="mono" style="font-size:11px"><?= e($gw['gateway_order_id']) ?></b></div>
      <?php endif; ?>
      <?php if ($gw && $gw['alasan_tolak'] && $sb === 'Ditolak'): ?><div class="m-row"><span>Alasan</span><b><?= e($gw['alasan_tolak']) ?></b></div><?php endif; ?></div>
    <div class="m-sec"><?= icon('package', 16) ?> Detail Pesanan</div>
    <div class="m-box"><div class="m-row"><span>Jenis Layanan</span><b><?= e($p['jenis_layanan']) ?></b></div><div class="m-row"><span>Berat Aktual</span><b><?= kg($p['berat_kg']) ?></b></div><div class="m-row"><span>Jumlah Tabung</span><b><?= $paket ?> Tabung</b></div></div>
    <div class="m-sec"><?= icon('cash', 16) ?> Rincian Biaya</div>
    <div class="m-box pink"><div class="m-row"><span style="color:var(--ink)"><?= e($p['jenis_layanan']) ?> (<?= $paket ?> tabung × <?= rupiah($p['harga_dasar']) ?>)</span><b><?= rupiah($p['harga_dasar'] * $paket) ?></b></div>
      <?php if ($rb['biaya_lebih'] > 0): ?><div class="m-row"><span style="color:var(--ink)">Kelebihan Berat</span><b><?= rupiah($rb['biaya_lebih']) ?></b></div><?php endif; ?>
      <?php foreach ($detail as $d): ?><div class="m-row"><span style="color:var(--ink)"><?= e($d['nama_biaya']) ?> (<?= (int)$d['jumlah'] ?>)</span><b><?= rupiah($d['subtotal_biaya']) ?></b></div><?php endforeach; ?>
      <?php if ($p['diskon'] > 0): ?><div class="m-row"><span class="green">Voucher Cuci Gratis</span><b class="green">− <?= rupiah($p['diskon']) ?></b></div><?php endif; ?>
      <div class="m-row total"><span>Total Pembayaran</span><b class="big"><?= rupiah($p['total_biaya']) ?></b></div></div>
    <?php if ($riwayat): ?>
      <div class="m-sec"><?= icon('clock', 16) ?> Riwayat Percobaan Pembayaran (<?= count($riwayat) ?>)</div>
      <?= tabel_riwayat_percobaan($riwayat, true) ?>
    <?php endif; ?>
    <?php if ($sb === 'Ditolak'): ?><div class="m-note"><?= icon('alert', 15) ?><span>Bukti pembayaran ditolak. Menunggu pelanggan mengunggah ulang, atau catat pembayaran tunai di kasir.</span></div><?php endif; ?>
  </div>
  <div class="modal-foot split"><a class="btn btn-outline-pink" href="<?= e($close) ?>">Tutup</a>
    <?php if ($sb === 'Lunas'): ?><a class="btn btn-primary" href="<?= e(url_with(['detail' => null, 'struk' => $p['id_pesanan']])) ?>"><?= icon('printer') ?> Lihat Struk</a>
    <?php else: ?><a class="btn btn-navy" href="<?= e(url_with(['detail' => null, 'tunai' => $p['id_pesanan']])) ?>"><?= icon('cash') ?> Catat Pembayaran Tunai</a><?php endif; ?></div>
<?php modal_end(); endif;

/* ---------- Preview Cetak Struk ---------- */
if (($p = $get('struk')) && $p['id_pembayaran']) {
    require_once APP_ROOT . '/includes/struk.php';
    echo modal_struk((int)$p['id_pesanan'], $close);
}
app_end();
