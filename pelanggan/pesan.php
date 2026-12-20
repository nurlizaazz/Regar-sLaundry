<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();
$me = q_row('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$pid]);
$layanan = q_all('SELECT id_layanan, jenis_layanan, kategori, harga_paket, berat_maks_kg, estimasi_hari FROM layanan WHERE status_aktif = 1 ORDER BY harga_paket');
$jenisList = [];
foreach ($layanan as $l) if ($l['kategori'] === 'reguler') $jenisList[$l['jenis_layanan']] = $l;
$biaya = q_all('SELECT * FROM biaya_tambahan WHERE status_aktif = 1 ORDER BY tarif');
$vouchers = q_all("SELECT * FROM voucher WHERE id_pelanggan = ? AND status_voucher = 'tersedia' ORDER BY id_voucher", [$pid]);
$radius = (float)app('radius_maks_km');

if (is_post()) {
    csrf_check();
    $err = [];
    $jenis = input('jenis'); $kat = input('kategori');
    $l = q_row('SELECT * FROM layanan WHERE jenis_layanan = ? AND kategori = ? AND status_aktif = 1', [$jenis, $kat]);
    if (!$l) $err[] = 'Pilih jenis layanan dan kecepatan pengerjaan.';
    $antar = input('jenis_pengantaran') === 'antar_jemput' ? 'antar_jemput' : 'antar_sendiri';
    $alamat = $jarak = null;
    if ($antar === 'antar_jemput') {
        $alamat = input('alamat_jemput');
        if (mb_strlen($alamat) < 5) $err[] = 'Alamat penjemputan wajib diisi.';
        else {
            // Jarak dihitung sistem dari alamat (bukan diisi pelanggan) — SRS UC-05.
            $geo = validasi_jarak_server($alamat, (string)input('geo_src'));
            if (!$geo['ok']) $err[] = $geo['pesan'] . ' Atau pilih "Antar Sendiri ke Outlet".';
            elseif (!$geo['boleh']) $err[] = "Antar-jemput ditolak: jarak alamat ke outlet {$geo['jarak_km']} km (maksimal {$radius} km). Silakan pilih \"Antar Sendiri ke Outlet\".";
            else $jarak = (float)$geo['jarak_km'];
        }
    }
    $idVoucher = (int)input('id_voucher', 0) ?: null;
    if ($idVoucher && !q_val("SELECT 1 FROM voucher WHERE id_voucher = ? AND id_pelanggan = ? AND status_voucher = 'tersedia'", [$idVoucher, $pid])) {
        $err[] = 'Voucher tidak valid atau sudah digunakan.';
    }
    if (!input('setuju')) $err[] = 'Anda perlu menyetujui ketentuan layanan.';
    $addon = array_map('intval', (array)($_POST['addon'] ?? []));

    if ($err) { keep_old(); foreach ($err as $m) flash('danger', $m); redirect('pelanggan/pesan.php'); }

    $id = buat_pesanan([
        'id_pelanggan' => $pid, 'id_layanan' => $l['id_layanan'], 'id_voucher' => $idVoucher, 'kanal' => 'online',
        'jenis_pengantaran' => $antar, 'alamat_jemput' => $alamat, 'jarak_km' => $jarak, 'catatan' => input('catatan'), 'addon' => $addon,
    ]);
    clear_old();
    flash('success', 'Pesanan berhasil dibuat! Admin akan memeriksa dan menimbang cucian Anda.');
    redirect('pelanggan/pesanan.php?id=' . $id);
}

$oJenis = old('jenis', array_key_last($jenisList) ?? '');
$oKat = old('kategori', 'reguler');
$oAntar = old('jenis_pengantaran', 'antar_sendiri');
$oAddon = old('addon', []);
// Pesan ulang: isi formulir dari pesanan sebelumnya
if (($ulang = (int)get('ulang', '0')) && empty($_SESSION['old'])) {
    $u = q_row('SELECT p.*, l.jenis_layanan, l.kategori FROM pesanan p JOIN layanan l USING (id_layanan) WHERE p.id_pesanan = ? AND p.id_pelanggan = ?', [$ulang, $pid]);
    if ($u) {
        [$oJenis, $oKat, $oAntar] = [$u['jenis_layanan'], $u['kategori'], $u['jenis_pengantaran']];
        foreach (detail_biaya($ulang) as $d) $oAddon[$d['id_biaya']] = (int)$d['jumlah'];
        $_SESSION['old'] = ['alamat_jemput' => $u['alamat_jemput'], 'catatan' => $u['catatan_persetujuan']];
        flash('info', 'Formulir diisi dari pesanan ' . $u['kode_pesanan'] . '. Periksa kembali sebelum memesan.');
    }
}

app_start('Pemesanan Laundry', 'pesan');
page_head('Pesan Layanan Laundry Baru', 'Isi detail cucian dan pilih layanan laundry sesuai kebutuhan Anda.', '<span class="geo-badge" data-geo-badge>' . icon('check-circle', 15) . '<span>Hanya Menerima Antar-Jemput Radius Maks. ' . $radius . ' KM<br><small>(Posisi Anda: belum dicek)</small></span></span>', 'Formulir Pesanan Online'); ?>

<form id="form-pesan" method="post" data-layanan='<?= e(json_encode($layanan)) ?>'>
  <?= csrf_field() ?>
  <input type="hidden" name="id_layanan" value="">

  <section class="card">
    <div class="card-head"><div class="card-title"><span class="step-no">1</span><div><h3>Pilih Jenis Layanan Utama</h3><p>Kapasitas maksimal <?= (int)app('berat_per_paket') ?> kg per paket timbangan</p></div></div></div>
    <div class="opt-grid">
      <?php $ics = ['washer', 'layers', 'sparkles']; $i = 0; foreach ($jenisList as $j => $l): ?>
        <label class="opt"><input type="radio" name="jenis" value="<?= e($j) ?>" <?= checked($oJenis, $j) ?> required><span class="radio"></span>
          <span class="opt-ic"><?= icon($ics[$i++ % 3], 17) ?></span><b><?= e($j) ?></b>
          <small><?= ['Cuci bersih & pengeringan higienis', 'Cuci higienis, kering & lipat rapi', 'Paket komplit siap pakai, disetrika gosok rapi licin'][($i - 1) % 3] ?></small>
          <span class="opt-foot"><strong data-harga-jenis="<?= e($j) ?>"><?= rupiah($l['harga_paket']) ?></strong><small>Maks <?= kg($l['berat_maks_kg']) ?></small></span></label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><div class="card-title"><span class="step-no">2</span><div><h3>Pilih Kecepatan Pengerjaan</h3><p>Waktu selesai fleksibel sesuai kebutuhan Anda</p></div></div></div>
    <div class="grid g2">
      <label class="opt"><input type="radio" name="kategori" value="reguler" <?= checked($oKat, 'reguler') ?>><span class="radio"></span><b>Reguler (Standar 2 Hari)</b><small>Harga paket normal tanpa biaya tambahan</small><span class="opt-foot"><span class="badge badge-success">Tarif Normal</span></span></label>
      <label class="opt"><input type="radio" name="kategori" value="ekspres" <?= checked($oKat, 'ekspres') ?>><span class="radio"></span><b>Ekspres (Selesai 24 Jam)</b><small>Prioritas mesin &amp; penanganan kilat</small><span class="opt-foot"><span class="badge badge-pink">Kilat 24 Jam</span></span></label>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><div class="card-title"><span class="step-no">3</span><div><h3>Tambahan Item Khusus / Add-on</h3><p>Perlakuan spesifik agar serat kain tetap terlindungi dan bebas luntur</p></div></div><span class="badge badge-pink">Opsional</span></div>
    <?php foreach ($biaya as $b): $n = (int)($oAddon[$b['id_biaya']] ?? 0); ?>
      <div class="addon">
        <span class="card-ic" style="width:36px;height:36px"><?= icon(str_contains(strtolower($b['nama_biaya']), 'putih') ? 'shirt' : 'layers', 17) ?></span>
        <div class="meta"><b><?= e($b['nama_biaya']) ?></b><small class="muted"><?= str_contains(strtolower($b['nama_biaya']), 'putih') ? 'Dicuci terpisah agar tidak luntur' : 'Dicuci khusus tekstil tebal' ?></small></div>
        <span class="price">+ <?= rupiah($b['tarif']) ?> / <?= e($b['satuan']) ?></span>
        <span class="qty"><button type="button" data-step="-">−</button><input type="number" name="addon[<?= (int)$b['id_biaya'] ?>]" value="<?= $n ?>" min="0" max="50" data-addon data-tarif="<?= (int)$b['tarif'] ?>" data-nama="<?= e($b['nama_biaya']) ?>"><button type="button" data-step="+">+</button></span>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <div class="card-head"><div class="card-title"><span class="step-no">4</span><div><h3>Metode Pengiriman &amp; Alamat</h3><p>Pengecekan radius gratis ongkir otomatis</p></div></div></div>
    <div class="grid g2 mb-2">
      <label class="opt"><input type="radio" name="jenis_pengantaran" value="antar_jemput" <?= checked($oAntar, 'antar_jemput') ?>><span class="radio"></span><b>Antar &amp; Jemput Kurir Regar</b><small class="pink">Khusus area dalam radius maks. <?= $radius ?> KM dari outlet</small></label>
      <label class="opt"><input type="radio" name="jenis_pengantaran" value="antar_sendiri" <?= checked($oAntar, 'antar_sendiri') ?>><span class="radio"></span><b>Antar Sendiri ke Outlet</b><small>Drop-in langsung ke outlet (Wajib jika alamat di luar radius <?= $radius ?> KM)</small></label>
    </div>
    <div data-show-when="jenis_pengantaran=antar_jemput" class="mb-2">
      <?= geo_field('alamat_jemput', (string)old('alamat_jemput', $me['alamat'] ?? '')) ?>
    </div>
    <div class="form-group mb-0"><label>Catatan Khusus untuk Kasir / Petugas Cuci:</label><textarea name="catatan" maxlength="600" placeholder="Contoh: Baju kemeja putih tolong dipisah, deterjen wangi ekstra lembut."><?= e(old('catatan')) ?></textarea></div>
  </section>

  <section class="card">
    <div class="card-head"><div class="card-title"><span class="card-ic"><?= icon('receipt') ?></span><div><h3>Estimasi Pembayaran &amp; Ringkasan Pesanan</h3><p>Tinjau kembali rincian layanan sebelum konfirmasi</p></div></div></div>
    <div class="grid g-main">
      <div>
        <span class="label label-up">Rincian Item &amp; Potongan Biaya</span>
        <ul class="rincian" id="ringkasan"></ul>
        <?php if ($vouchers): ?>
          <div class="form-group mt-2"><label>Gunakan Voucher Cuci Gratis</label>
            <select name="id_voucher"><option value="">— Tidak memakai voucher —</option>
              <?php foreach ($vouchers as $v): ?><option value="<?= (int)$v['id_voucher'] ?>" <?= selected(old('id_voucher'), $v['id_voucher']) ?>><?= e($v['kode_voucher']) ?> · Gratis 1 paket</option><?php endforeach; ?>
            </select></div>
        <?php endif; ?>
      </div>
      <div>
        <div class="total-box"><small>Perkiraan Total Bayar</small><span class="big" id="estimasi-total">Rp 0</span><small class="muted" style="text-transform:none;font-weight:500">*Total final ditentukan setelah timbangan pasti oleh kasir outlet (maks <?= (int)app('berat_per_paket') ?> kg per paket).</small></div>
        <label class="check mt-2"><input type="checkbox" name="setuju" value="1" required> Saya menyetujui ketentuan layanan Regar's Laundry.</label>
        <button class="btn btn-primary btn-block btn-lg mt-2" type="submit">Buat Pesanan Laundry Sekarang <?= icon('arrow-right') ?></button>
      </div>
    </div>
  </section>
</form>
<?php clear_old(); app_end();
