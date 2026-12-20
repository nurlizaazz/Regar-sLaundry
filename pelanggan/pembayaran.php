<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/includes/qris.php';
require_login('pelanggan');
$pid = pelanggan_id();

if (is_post()) {
    csrf_check();
    $id = (int)input('id_pesanan');
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ? AND p.id_pelanggan = ?', [$id, $pid]);
    $metode = input('metode_pembayaran');
    try { dengan_kunci_bayar($id, function () use ($id, $pid, $metode) {
        $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ? AND p.id_pelanggan = ?', [$id, $pid]);   // dibaca ulang di dalam kunci
        if (!$p || $p['total_biaya'] === null) throw new RuntimeException('Tagihan belum tersedia. Tunggu cucian ditimbang admin.');
        if ($p['status_pesanan'] === 'Dibatalkan') throw new RuntimeException('Pesanan sudah dibatalkan.');
        if ($p['status_pembayaran'] === 'terverifikasi') throw new RuntimeException('Tagihan ini sudah lunas.');
        $oto = q_row("SELECT gateway, status_gateway FROM pembayaran WHERE id_pesanan = ?", [$id]);
        if ($p['status_pembayaran'] === 'menunggu' && $oto && $oto['gateway'] && $oto['status_gateway'] === 'menunggu') throw new RuntimeException('Masih ada pembayaran otomatis (QRIS/VA) yang aktif untuk tagihan ini. Batalkan terlebih dahulu sebelum memilih metode lain.');
        if ($p['status_pembayaran'] === 'menunggu') throw new RuntimeException('Pembayaran pesanan ini sudah dikirim dan sedang menunggu konfirmasi admin.');
        if (!in_array($metode, ['transfer', 'tunai'], true)) throw new RuntimeException('Pilih metode pembayaran yang tersedia.');
        $bukti = $metode === 'tunai' ? null : simpan_upload('bukti', 'bukti');
        if ($metode !== 'tunai' && !$bukti) throw new RuntimeException('Unggah file bukti pembayaran untuk Transfer Bank.');
        if ($p['id_pembayaran']) {
            q("UPDATE pembayaran SET tanggal_bayar = ?, metode_pembayaran = ?, jumlah_bayar = ?, status_pembayaran = 'menunggu', bukti_pembayaran = ?, gateway = NULL, lingkungan = NULL, uji = 0, status_dicek_at = NULL, dibayar_at = NULL, gateway_order_id = NULL,
               gateway_transaksi_id = NULL, status_gateway = NULL, qris_string = NULL, qris_url = NULL, va_bank = NULL, va_number = NULL, va_biller = NULL, kedaluwarsa_at = NULL, alasan_tolak = NULL WHERE id_pembayaran = ? AND status_pembayaran <> 'terverifikasi'",
                [now_str(), $metode, $p['total_biaya'], $bukti, $p['id_pembayaran']]);
        } else {
            q("INSERT INTO pembayaran (id_pesanan, tanggal_bayar, metode_pembayaran, jumlah_bayar, status_pembayaran, bukti_pembayaran) VALUES (?,?,?,?, 'menunggu', ?)",
                [$id, now_str(), $metode, $p['total_biaya'], $bukti]);
        }
        catat_percobaan_manual($id, $metode, (int)$p['total_biaya'], 'menunggu', $metode === 'tunai' ? 'Akan dibayar tunai di kasir/kurir.' : 'Bukti transfer diunggah.');
        if ($metode === 'tunai') {
            kirim_notifikasi($pid, $id, 'Pembayaran tunai dipilih', "Pesanan {$p['kode_pesanan']}: siapkan uang tunai " . rupiah($p['total_biaya']) . ' saat mengambil cucian di kasir atau saat kurir mengantar.');
            flash('success', 'Metode tunai tercatat. Bayar di kasir atau ke kurir; kasir akan mengonfirmasi pembayaran.');
        } else {
            kirim_notifikasi($pid, $id, 'Bukti pembayaran terkirim', "Bukti pembayaran {$p['kode_pesanan']} sebesar " . rupiah($p['total_biaya']) . ' sedang diverifikasi kasir (5–10 menit).');
            flash('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi kasir.');
        }
    }); } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('pelanggan/pembayaran.php?id=' . $id);
}

$tagihan = q_all(sql_pesanan() . " WHERE p.id_pelanggan = ? AND p.total_biaya IS NOT NULL AND p.status_pesanan <> 'Dibatalkan' AND (b.id_pembayaran IS NULL OR b.status_pembayaran <> 'terverifikasi') ORDER BY p.id_pesanan DESC", [$pid]);
$id = (int)get('id', '0');
$p = $id ? q_row(sql_pesanan() . ' WHERE p.id_pesanan = ? AND p.id_pelanggan = ?', [$id, $pid]) : ($tagihan[0] ?? null);
$menungguTimbang = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND total_biaya IS NULL AND status_pesanan <> 'Dibatalkan'", [$pid]);

app_start('Pembayaran & Tagihan', 'bayar');
$badge = $p ? '<span class="badge badge-success" style="padding:8px 14px">' . icon('check-circle', 14) . ' Tagihan #' . e($p['kode_pesanan']) . ' · ' . e(status_bayar(bayar_dari_row($p), $p)) . '</span>' : '';
page_head('Pembayaran & Tagihan', 'Bayar tagihan cucian Anda dengan Dynamic QRIS (lunas otomatis), Transfer Bank, atau Tunai di kasir.', $badge);

if (!$p): ?>
  <div class="card empty"><?= icon('wallet', 48) ?><h3>Tidak ada tagihan yang perlu dibayar</h3>
    <p><?= $menungguTimbang ? "$menungguTimbang pesanan masih menunggu ditimbang. Tagihan muncul setelah admin menimbang cucian Anda." : 'Semua tagihan Anda sudah lunas.' ?></p>
    <a class="btn btn-soft btn-pill" href="<?= url('pelanggan/riwayat.php') ?>">Lihat Riwayat Transaksi</a></div>
<?php app_end(); exit; endif;
$bayar = bayar_dari_row($p);
$sb = status_bayar($bayar, $p);
$detail = detail_biaya((int)$p['id_pesanan']);
$qris = qris_data((int)$p['id_pesanan']);
$bayar = bayar_dari_row(q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$p['id_pesanan']]));
$sb = status_bayar($bayar, $p);
$otoAktif = $qris && $qris['status_gateway'] === 'menunggu' && $qris['status_pembayaran'] === 'menunggu';   // QRIS / VA aktif
$qrisAktif = $otoAktif && $qris['metode_pembayaran'] === 'qris';
$vaAktif = $otoAktif && $qris['metode_pembayaran'] === 'transfer';
?>

<div class="grid g-main">
  <section class="card">
    <div class="info-box" style="background:var(--navy-50);border:0">
      <div class="flex wrap between">
        <div class="card-title"><span class="card-ic" style="background:var(--pink);color:#fff"><?= icon('receipt') ?></span><div><h3 class="mb-0">Tagihan <?= $sb === 'Lunas' ? 'Lunas' : 'Siap Bayar' ?> <?= badge_bayar($sb) ?></h3><small class="muted">Order ID: <b class="navy">#<?= e($p['kode_pesanan']) ?></b> · <?= e(tgl($p['tanggal_pesan'])) ?></small></div></div>
      </div>
    </div>
    <div class="flex between mt-3"><span class="label label-up mb-0">Rincian Cucian &amp; Layanan</span><span class="badge badge-pink"><?= e($p['jenis_layanan']) ?> · <?= ucfirst($p['kategori']) ?></span></div>
    <?= render_rincian_biaya($p, $detail) ?>
    <div class="total-box mt-2 flex between wrap" style="background:var(--navy-50);border:0">
      <div><small>Total Tagihan yang Harus Dibayar</small><span class="big"><?= rupiah($p['total_biaya']) ?></span></div>
      <?php if ($tagihan && count($tagihan) > 1): ?>
        <form method="get"><label>Pilih Tagihan</label><select name="id" onchange="this.form.submit()"><?php foreach ($tagihan as $t): ?><option value="<?= $t['id_pesanan'] ?>" <?= selected($t['id_pesanan'], $p['id_pesanan']) ?>><?= e($t['kode_pesanan']) ?> · <?= rupiah($t['total_biaya']) ?></option><?php endforeach; ?></select></form>
      <?php endif; ?>
    </div>
  </section>

  <aside>
    <section class="card">
      <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('wallet') ?></span><div><h3>Status Pembayaran</h3><p>Tagihan #<?= e($p['kode_pesanan']) ?></p></div></div></div>
      <?php if ($sb === 'Lunas'): ?>
        <div class="note green"><?= icon('check-circle', 16) ?><span>Pembayaran sudah <b>lunas</b>. Terima kasih! Struk dapat dilihat di menu Riwayat Transaksi.</span></div>
      <?php elseif ($bayar && $bayar['status_pembayaran'] === 'menunggu' && $bayar['metode_pembayaran'] === 'transfer'): ?>
        <div class="note amber"><?= icon('hourglass', 16) ?><span>Bukti transfer dikirim <?= e(tgl($bayar['tanggal_bayar'])) ?> dan <b>sedang diperiksa admin</b>. Anda akan mendapat notifikasi setelah diverifikasi.</span></div>
      <?php elseif ($bayar && $bayar['status_pembayaran'] === 'menunggu' && $bayar['metode_pembayaran'] === 'tunai'): ?>
        <div class="note amber"><?= icon('cash', 16) ?><span>Anda memilih <b>bayar tunai</b>. Siapkan <?= rupiah($p['total_biaya']) ?> saat mengambil cucian atau saat kurir datang; admin akan mencatat pembayaran.</span></div>
      <?php elseif ($otoAktif && !empty($qris['menunggu_konfirmasi'])): ?>
        <div class="note amber"><?= icon('refresh', 16) ?><span>Masa berlaku <?= e(label_bayar_otomatis($qris)) ?> sudah habis. Status akhirnya <b>sedang dipastikan ke Midtrans</b>; halaman diperbarui otomatis.</span></div>
      <?php elseif ($qrisAktif): ?>
        <div class="note amber"><?= icon('qr', 16) ?><span>QRIS aktif menunggu pembayaran. Pindai QR di bawah; status berubah <b>Lunas</b> otomatis.</span></div>
      <?php elseif ($vaAktif): ?>
        <div class="note amber"><?= icon('bank', 16) ?><span>Virtual Account <?= e(VA_BANK[$qris['va_bank']] ?? '') ?> aktif menunggu transfer. Status berubah <b>Lunas</b> otomatis setelah dana masuk.</span></div>
      <?php elseif ($sb === 'Ditolak'): $alasanT = q_val('SELECT alasan_tolak FROM pembayaran WHERE id_pesanan = ?', [$p['id_pesanan']]); ?>
        <div class="note" style="background:var(--red-50);color:var(--red);border-color:#F8CACA"><?= icon('alert', 16) ?><span><?= $bayar['metode_pembayaran'] === 'qris' ? e($alasanT ?: 'QRIS sebelumnya tidak berhasil.') : 'Bukti pembayaran sebelumnya ditolak admin' . ($alasanT ? ': <b>' . e($alasanT) . '</b>' : '') . '.' ?> Silakan pilih metode pembayaran lagi.</span></div>
      <?php else: ?>
        <div class="note"><?= icon('info', 16) ?><span>Belum dibayar. Pilih metode pembayaran di bawah.</span></div>
      <?php endif; ?>
      <div class="pay-total mt-2"><small>Total Tagihan</small><b><?= rupiah($p['total_biaya']) ?></b></div>
    </section>
  </aside>
</div>

<?php
$bisaPilih = $sb !== 'Lunas' && !($bayar && $bayar['status_pembayaran'] === 'menunggu' && !$otoAktif);
$jamBerlaku = round((int)app('qris_berlaku_menit', 1440) / 60);
$otoOn = qris_mode() !== 'nonaktif';
$qrisOn = $otoOn || $qrisAktif; // pembayaran lama tetap dapat dibatalkan
$vaOn = $otoOn || $vaAktif;
if ($bisaPilih): ?>
<section class="card pay-methods" id="pay-methods">
  <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('cash') ?></span><div><h3>Pilih Metode Pembayaran</h3><p>Pilih salah satu cara membayar tagihan <b><?= rupiah($p['total_biaya']) ?></b>.</p></div></div></div>
  <?php if (!$otoOn && app_env() === 'development'): ?>
    <div class="note amber mb-2"><?= icon('info', 15) ?><span><?= e(midtrans_konfig_salah() ?? 'Periksa konfigurasi Midtrans.') ?> Isi Server Key Sandbox untuk mengaktifkan QRIS/VA.</span></div>
  <?php endif; ?>
  <div class="pm-grid">
    <label class="pm-card <?= $qrisOn ? '' : 'pm-off' ?>"><input type="radio" name="pm" value="qris" <?= $qrisAktif ? 'checked' : '' ?> <?= $qrisOn ? '' : 'disabled' ?>><span class="pm-ic tone-pink"><?= icon('qr', 22) ?></span>
      <span class="pm-txt"><b>QRIS</b><small><?= $otoOn ? 'Scan pakai m-banking / e-wallet. Lunas otomatis, tanpa unggah bukti.' : 'Belum tersedia di outlet ini. Gunakan Transfer Bank atau Tunai.' ?></small></span><span class="badge <?= $otoOn ? 'badge-success' : 'badge-muted' ?>"><?= $otoOn ? 'Otomatis' : 'Belum aktif' ?></span></label>
    <label class="pm-card"><input type="radio" name="pm" value="transfer" <?= $vaAktif ? 'checked' : '' ?>><span class="pm-ic tone-blue"><?= icon('bank', 22) ?></span>
      <span class="pm-txt"><b>Transfer Bank</b><small><?= $otoOn ? 'Virtual Account BCA/BNI/BRI/Mandiri (lunas otomatis) atau transfer manual dengan bukti.' : 'Transfer ke rekening outlet lalu unggah bukti untuk dicek admin.' ?></small></span></label>
    <label class="pm-card"><input type="radio" name="pm" value="tunai"><span class="pm-ic tone-green"><?= icon('cash', 22) ?></span>
      <span class="pm-txt"><b>Tunai</b><small>Bayar di kasir outlet atau ke kurir saat cucian diantar.</small></span></label>
  </div>

  <!-- ===== QRIS ===== -->
  <div class="pm-panel <?= $qrisAktif ? '' : 'hidden' ?>" data-pm-panel="qris">
    <div class="note amber mb-2 <?= $vaAktif ? '' : 'hidden' ?>" data-lock-note="va"><?= icon('info', 15) ?><span>Masih ada Virtual Account aktif. Batalkan VA terlebih dahulu (menu Transfer Bank) agar tidak terjadi pembayaran ganda.</span></div>
    <?php if (!$qrisOn): ?><div class="note"><?= icon('info', 15) ?><span>Pembayaran QRIS otomatis belum diaktifkan. Silakan pilih Transfer Bank atau Tunai.</span></div><?php else: ?>
    <div class="qris-card auto-card" id="qris-card" data-jenis="qris" data-api="<?= e(url('api/qris.php')) ?>" data-id="<?= (int)$p['id_pesanan'] ?>" data-token="<?= e(csrf_token()) ?>"
      data-mode="<?= e(qris_mode()) ?>" data-aktif="<?= $qrisAktif ? '1' : '0' ?>">
      <div class="qris-wrap">
        <div class="qris-box" data-qris-box>
          <div class="qris-empty" data-auto-empty><?= icon('qr', 64) ?><small class="muted">Menyiapkan QRIS…</small></div>
          <div class="qris-live hidden" data-auto-live>
            <div class="qris-head"><b>QRIS</b><span>REGAR'S LAUNDRY</span></div>
            <div class="qr" data-qr></div>
            <div class="qris-amt" data-auto-amt></div>
            <small class="muted mono" data-auto-trx></small>
            <small class="muted" data-auto-mode></small>
            <div class="qr-aksi">
              <button type="button" class="btn btn-light btn-sm" data-qr-salin><?= icon('copy', 15) ?> Salin Gambar QR</button>
              <button type="button" class="btn btn-light btn-sm" data-qr-unduh><?= icon('download', 15) ?> Unduh QR</button>
              <?php if (app_env() === 'development' && !app('midtrans_production')): ?>
                <button type="button" class="btn btn-light btn-sm hidden" data-qr-url-salin><?= icon('link', 15) ?> Salin Link QR (Simulator Sandbox)</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="qris-info">
          <div class="qris-status"><span class="pill gray" data-auto-status>Belum dibuat</span></div>
          <div class="qris-timer-box"><small>Batas waktu pembayaran</small><b data-auto-timer>—</b><small class="muted" data-auto-exp></small></div>
          <ol class="qris-steps" data-qr-real-steps>
            <li>Buka aplikasi m-banking atau e-wallet (GoPay, OVO, DANA, ShopeePay, BCA, dll.).</li>
            <li>Pilih menu <b>Scan / Bayar QRIS</b>, lalu pindai QR ini.</li>
            <li>Nominal <b><?= rupiah($p['total_biaya']) ?></b> sudah terisi otomatis — cukup konfirmasi.</li>
            <li>Status di halaman ini berubah menjadi <b>Lunas</b> sendiri setelah pembayaran diterima.</li>
          </ol>
          <div class="qris-auto-note" data-auto-note><?= icon('refresh', 14) ?> <span>QR berlaku <?= $jamBerlaku ?> jam. Tidak perlu unggah bukti.</span></div>
          <div class="flex wrap gap-sm mt-2">
            <button type="button" class="btn btn-primary hidden" data-auto-buat data-lock-auto><?= icon('qr', 16) ?> <span>Buat QRIS Baru</span></button>
            <button type="button" class="btn btn-light hidden" data-auto-batal><?= icon('x', 16) ?> Batalkan QRIS &amp; Ganti Metode</button>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ===== TRANSFER ===== -->
  <div class="pm-panel <?= $vaAktif ? '' : 'hidden' ?>" data-pm-panel="transfer">
    <div class="note amber mb-2 <?= $qrisAktif ? '' : 'hidden' ?>" data-lock-note="qris"><?= icon('info', 15) ?><span>Masih ada QRIS aktif. Batalkan QRIS terlebih dahulu (pilih QRIS → <b>Batalkan &amp; Ganti Metode</b>) agar tidak terjadi pembayaran ganda.</span></div>
    <div class="sub-tabs">
      <label class="sub-tab <?= $vaOn ? '' : 'pm-off' ?>"><input type="radio" name="tf" value="va" <?= $vaOn ? 'checked' : 'disabled' ?>><b><?= icon('zap', 15) ?> Virtual Account</b><small><?= $otoOn ? 'Otomatis · tanpa bukti' : 'Belum aktif' ?></small></label>
      <label class="sub-tab"><input type="radio" name="tf" value="manual" <?= $vaAktif ? 'disabled' : '' ?> <?= $vaOn ? '' : 'checked' ?>><b><?= icon('upload', 15) ?> Transfer Manual</b><small>Unggah bukti · dicek admin</small></label>
    </div>

    <!-- Virtual Account (otomatis) -->
    <div data-tf-panel="va" class="<?= $vaOn ? '' : 'hidden' ?>">
      <?php if ($vaOn): ?>
      <div class="auto-card" id="va-card" data-jenis="va" data-api="<?= e(url('api/qris.php')) ?>" data-id="<?= (int)$p['id_pesanan'] ?>" data-token="<?= e(csrf_token()) ?>" data-aktif="<?= $vaAktif ? '1' : '0' ?>">
        <div data-va-pilih class="<?= $vaAktif ? 'hidden' : '' ?>">
          <span class="label label-up">Pilih bank Virtual Account</span>
          <div class="bank-grid">
            <?php foreach (VA_BANK as $kode => $nama): ?>
              <label class="bank-chip"><input type="radio" name="va_bank" value="<?= $kode ?>" <?= $kode === 'bca' ? 'checked' : '' ?>><span><?= e($nama) ?></span></label>
            <?php endforeach; ?>
          </div>
          <small class="muted d-block mt-1">Bisa ditransfer dari bank mana pun (antarbank) maupun e-wallet yang mendukung transfer bank.</small>
          <button type="button" class="btn btn-primary mt-2" data-auto-buat data-lock-auto><?= icon('bank', 16) ?> <span>Buat Nomor Virtual Account</span></button>
        </div>
        <div class="va-live hidden" data-auto-live>
          <div class="qris-wrap">
            <div class="va-box">
              <small class="muted">Bank tujuan</small><b class="va-bank" data-va-bank>—</b>
              <div data-va-biller-row class="hidden"><small class="muted">Kode Perusahaan (Biller)</small><b class="va-num mono" data-va-biller></b></div>
              <small class="muted" data-va-label>Nomor Virtual Account</small>
              <div class="va-row"><b class="va-num mono" data-va-no>—</b><button type="button" class="btn btn-light btn-sm" data-va-copy><?= icon('copy', 14) ?> Salin</button></div>
              <small class="muted">Nominal transfer (harus tepat)</small><b class="qris-amt" data-auto-amt></b>
              <small class="muted mono" data-auto-trx></small>
            </div>
            <div class="qris-info">
              <div class="qris-status"><span class="pill gray" data-auto-status>—</span></div>
              <div class="qris-timer-box"><small>Batas waktu transfer</small><b data-auto-timer>—</b><small class="muted" data-auto-exp></small></div>
              <ol class="qris-steps" data-qr-real-steps>
                <li>Buka m-banking / ATM / internet banking, pilih menu <b>Transfer → Virtual Account</b> (atau transfer antarbank).</li>
                <li>Masukkan nomor VA di samping<span data-va-mandiri class="hidden"> (Mandiri: menu <b>Bayar → Multipayment</b>, isi kode perusahaan lalu nomor tagihan)</span>.</li>
                <li>Pastikan nama tagihan <b>Regar's Laundry</b> dan nominal <b><?= rupiah($p['total_biaya']) ?></b>, lalu konfirmasi.</li>
                <li>Status di halaman ini berubah menjadi <b>Lunas</b> sendiri setelah dana masuk — tanpa unggah bukti.</li>
              </ol>
              <button type="button" class="btn btn-light" data-auto-batal><?= icon('x', 16) ?> Batalkan VA &amp; Ganti Metode</button>
            </div>
          </div>
        </div>
        <div class="qris-auto-note mt-2" data-auto-note><?= icon('refresh', 14) ?> <span>Nomor VA berlaku <?= $jamBerlaku ?> jam dan khusus untuk tagihan ini.</span></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Transfer manual + bukti (diverifikasi admin) -->
    <div data-tf-panel="manual" class="<?= $vaOn ? 'hidden' : '' ?>">
    <div class="note amber mb-2 <?= $otoAktif ? '' : 'hidden' ?>" data-lock-note="auto"><?= icon('info', 15) ?><span>Masih ada pembayaran otomatis (QRIS/VA) yang aktif. Batalkan dulu agar tidak terjadi pembayaran ganda.</span></div>
    <div class="grid g2">
      <div>
        <span class="label label-up">Transfer ke rekening outlet</span>
        <div class="rek-box">
          <span class="card-ic tone-blue" style="width:44px;height:44px"><?= icon('bank', 20) ?></span>
          <div class="meta"><b class="rek-no mono"><?= e(preg_replace('/^(\S+)\s+([\d-]+).*$/', '$1 $2', app('rekening_bank'))) ?></b><small><?= e(app('rekening_bank')) ?></small></div>
          <button type="button" class="btn btn-light btn-sm" data-copy="<?= e(preg_replace('/\D/', '', app('rekening_bank'))) ?>"><?= icon('copy', 14) ?> Salin No.</button>
        </div>
        <div class="form-group mt-2"><label>Nominal Transfer</label><div class="input-locked"><input type="text" value="<?= rupiah($p['total_biaya']) ?>" readonly tabindex="-1" aria-readonly="true"><?= icon('lock', 16) ?></div><div class="form-hint">Transfer tepat sesuai nominal agar mudah diverifikasi.</div></div>
        <div class="form-group mb-0"><label>Tagihan / Order ID</label><div class="input-locked"><input type="text" value="#<?= e($p['kode_pesanan']) ?> — <?= e($p['jenis_layanan']) ?>" readonly tabindex="-1" aria-readonly="true"><?= icon('lock', 16) ?></div></div>
      </div>
      <form method="post" enctype="multipart/form-data" data-validate novalidate>
        <?= csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= (int)$p['id_pesanan'] ?>"><input type="hidden" name="metode_pembayaran" value="transfer">
        <div class="form-group"><label>Foto / File Bukti Transfer <span class="req">*</span></label>
          <label class="dropzone"><input type="file" name="bukti" accept="image/jpeg,image/png,image/webp,application/pdf" required><?= icon('image', 28) ?><b>Klik untuk memilih file</b><br><small class="muted">Format JPG, PNG, WEBP, atau PDF (maks. <?= (int)app('maks_upload_mb') ?> MB)</small><div class="pink mt-1" data-filename></div></label></div>
        <div class="flex between wrap gap-sm"><small class="muted">*Admin memverifikasi bukti transfer maks. 5–10 menit (jam operasional).</small>
          <button class="btn btn-primary" type="submit" data-lock-auto <?= $otoAktif ? 'disabled' : '' ?>><?= icon('upload') ?> Kirim Bukti Transfer</button></div>
      </form>
    </div>
    </div>
  </div>

  <!-- ===== TUNAI ===== -->
  <div class="pm-panel hidden" data-pm-panel="tunai">
    <form method="post" class="flex between wrap gap-sm" style="align-items:center">
      <?= csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= (int)$p['id_pesanan'] ?>"><input type="hidden" name="metode_pembayaran" value="tunai">
      <div class="note green" style="flex:1 1 320px;margin:0"><?= icon('cash', 16) ?><span>Bayar tunai <b><?= rupiah($p['total_biaya']) ?></b> di kasir outlet <?= e(app('alamat')) ?> atau ke kurir saat cucian diantar. Admin akan mencatat pembayaran Anda.</span></div>
      <button class="btn btn-primary" type="submit" data-lock-auto <?= $otoAktif ? 'disabled' : '' ?>><?= icon('check-circle') ?> Saya Bayar Tunai</button>
    </form>
    <div class="note amber mt-2 <?= $otoAktif ? '' : 'hidden' ?>" data-lock-note="auto"><?= icon('info', 15) ?><span>Batalkan pembayaran otomatis (QRIS/VA) yang aktif terlebih dahulu sebelum memilih tunai.</span></div>
  </div>
</section>
<?php endif; ?>

<?php $riwayat = riwayat_percobaan((int)$p['id_pesanan']); if ($riwayat): ?>
<section class="card">
  <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('clock') ?></span><div><h3>Riwayat Percobaan Pembayaran</h3><p>Semua percobaan untuk tagihan ini tetap tersimpan, termasuk yang dibatalkan atau kedaluwarsa.</p></div></div></div>
  <?= tabel_riwayat_percobaan($riwayat) ?>
</section>
<?php endif; ?>

<div class="grid g3">
  <div class="stat-card"><span class="stat-ic tone-pink"><?= icon('check-circle') ?></span><div><b style="font-size:14px">100% Transparan &amp; Akurat</b><em>Timbangan digital terkalibrasi, presisi sesuai nota fisik.</em></div></div>
  <div class="stat-card"><span class="stat-ic tone-pink"><?= icon('shield') ?></span><div><b style="font-size:14px">Pembayaran QRIS Standar BI</b><em>Terhubung gateway bank Indonesia berlisensi resmi.</em></div></div>
  <div class="stat-card"><span class="stat-ic tone-pink"><?= icon('headset') ?></span><div><b style="font-size:14px">Bantuan Kasir Siaga</b><em>Kendala pembayaran? Hubungi WhatsApp <?= e(app('telepon')) ?>.</em></div></div>
</div>
<script src="<?= asset('js/vendor/qrcode.js') ?>"></script>
<?php app_end();
