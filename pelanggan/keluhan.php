<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();
const KENDALA = ['Kurang Wangi / Apek', 'Masih Kusut / Kurang Rapi', 'Pakaian Kurang / Tertukar', 'Kendala Lainnya'];

if (is_post()) {
    csrf_check();
    $isi = trim((string)input('isi_keluhan'));
    $kendala = in_array(input('kendala'), KENDALA, true) ? input('kendala') : 'Kendala Lainnya';
    $idP = (int)input('id_pesanan', 0) ?: null;
    try {
        if (mb_strlen($isi) < 10) throw new RuntimeException('Ceritakan kendala Anda minimal 10 karakter.');
        if ($idP && !q_val('SELECT 1 FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?', [$idP, $pid])) $idP = null;
        $foto = simpan_upload('foto', 'keluhan');
        // Kategori & lampiran disimpan dalam teks keluhan (tabel keluhan tidak punya kolom khusus).
        $teks = "[$kendala] $isi" . ($foto ? "\n[Foto: $foto]" : '');
        q("INSERT INTO keluhan (id_pelanggan, id_pesanan, isi_keluhan, tanggal_keluhan, status_keluhan) VALUES (?,?,?,?, 'diajukan')", [$pid, $idP, $teks, now_str()]);
        clear_old();
        flash('success', 'Keluhan terkirim ke kasir. Kami akan segera menindaklanjuti.');
    } catch (RuntimeException $e) {
        keep_old();
        flash('danger', $e->getMessage());
    }
    redirect('pelanggan/keluhan.php');
}

$pesanan = q_all('SELECT p.id_pesanan, p.kode_pesanan, l.jenis_layanan FROM pesanan p JOIN layanan l USING (id_layanan) WHERE p.id_pelanggan = ? ORDER BY p.id_pesanan DESC LIMIT 30', [$pid]);
$keluhan = q_all('SELECT k.*, p.kode_pesanan FROM keluhan k LEFT JOIN pesanan p ON p.id_pesanan = k.id_pesanan WHERE k.id_pelanggan = ? ORDER BY k.id_keluhan DESC', [$pid]);
$wa = 'https://wa.me/62' . ltrim(preg_replace('/\D/', '', app('telepon')), '0');

app_start('Pusat Keluhan', 'keluhan'); ?>
<section class="welcome flex wrap between" style="gap:24px;align-items:center">
  <div style="max-width:420px">
    <span class="pill pink" style="font-size:10.5px"><?= icon('headset', 12) ?> BANTUAN &amp; KOMPLAIN PELANGGAN</span>
    <h1 class="mt-1" style="color:var(--ink);font-size:32px">Ada Kendala dengan Cucian Anda?</h1>
    <p>Kami selalu ingin memberikan hasil terbaik. Jika pakaian terasa kurang wangi, kurang rapi, atau ada kendala lain, jangan ragu hubungi kami atau kirim pesan di bawah ini.</p>
  </div>
  <div class="m-box pink flex" style="max-width:440px;margin:0"><span class="stat-ic" style="background:var(--pink);color:#fff;border-radius:50%"><?= icon('shield', 20) ?></span><div><b style="color:var(--ink)">Garansi Cuci Ulang 100% Gratis</b><br><small>Bila pakaian belum wangi atau kurang licin, kami cuci ulang tanpa biaya tambahan.</small></div></div>
</section>

<div class="grid" style="grid-template-columns:minmax(0,1fr) minmax(0,1.6fr)">
  <div>
    <section class="card">
      <div class="flex between"><span class="stat-ic tone-green"><?= icon('message', 20) ?></span><span class="pill green dot" style="font-size:10.5px">Respon Cepat Kasir</span></div>
      <h3 class="mt-2" style="color:var(--ink)">WhatsApp Langsung ke Kasir</h3>
      <b class="pink"><?= e(app('telepon')) ?></b>
      <p class="mt-1" style="font-size:12.5px">Cara tercepat menyampaikan kendala atau tanya pesanan. Kasir siap membantu setiap hari pukul 07.00 - 21.00 WIB.</p>
      <a class="btn btn-block btn-pill" style="background:#059669;color:#fff" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('message') ?> Chat via WhatsApp</a>
    </section>
    <section class="card">
      <div class="flex"><span class="stat-ic tone-pink"><?= icon('store', 20) ?></span><div><b style="color:var(--ink)">Outlet Regar's Laundry</b><br><small class="muted">Buka Setiap Hari (07.00 - 21.00 WIB)</small></div></div>
      <div class="m-box mt-2" style="font-size:12.5px"><div class="flex gap-sm"><?= icon('map-pin', 14, 'pink') ?> <?= e(app('alamat')) ?>, <?= e(app('kota')) ?></div><div class="flex gap-sm mt-1"><?= icon('phone', 14, 'pink') ?> Hotline: <?= e(app('telepon')) ?></div></div>
      <p class="mb-0" style="font-size:12.5px">Anda juga bisa langsung membawa pakaian ke kasir outlet untuk dicek dan langsung dicuci ulang saat itu juga.</p>
    </section>
    <?php if ($keluhan): ?>
    <section class="card">
      <h3 style="color:var(--ink)">Riwayat Keluhan Anda</h3>
      <?php foreach ($keluhan as $k):
          preg_match('/^\[([^\]]+)\]\s*/', $k['isi_keluhan'], $mk); $isiTampil = preg_replace(['/^\[[^\]]+\]\s*/', '/\n\[Foto: [^\]]+\]$/'], '', $k['isi_keluhan']);
          preg_match('/\[Foto: ([^\]]+)\]/', $k['isi_keluhan'], $mf); ?>
        <div class="complaint"><div class="flex between wrap"><b class="navy" style="font-size:13px"><?= e($k['kode_pesanan'] ? '#' . $k['kode_pesanan'] : 'Keluhan Umum') ?></b><?= $k['status_keluhan'] === 'selesai' ? pill('Ditanggapi', 'green', 'check-circle') : pill('Menunggu', 'amber', 'clock') ?></div>
          <small class="muted"><?= e(tgl($k['tanggal_keluhan'])) ?><?= !empty($mk[1]) ? ' · ' . e($mk[1]) : '' ?></small>
          <p class="mt-1 mb-0" style="font-size:13px"><?= nl2br(e($isiTampil)) ?></p>
          <?php if (!empty($mf[1])): ?><a class="btn-detail mt-1" target="_blank" href="<?= url($mf[1]) ?>"><?= icon('image', 13) ?> Lihat foto</a><?php endif; ?>
          <?php if ($k['tanggapan_admin']): ?><div class="reply"><b class="navy">Tanggapan Admin:</b><br><?= nl2br(e($k['tanggapan_admin'])) ?></div><?php endif; ?></div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>

  <section class="card" style="align-self:start">
    <h2 style="color:var(--ink);font-size:22px;margin-bottom:2px">Formulir Aduan / Keluhan</h2>
    <p class="muted" style="font-size:12px;border-bottom:1px solid var(--line);padding-bottom:14px">Isi form singkat ini, pesan Anda akan langsung diteruskan ke kasir untuk ditindaklanjuti.</p>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-group"><label style="color:var(--ink)">Nomor Pesanan / Nota <span class="req">*</span></label>
        <select name="id_pesanan" class="soft-input"><?php if (!$pesanan): ?><option value="">— Belum ada pesanan —</option><?php endif; ?>
          <?php foreach ($pesanan as $i => $p): ?><option value="<?= $p['id_pesanan'] ?>" <?= selected(old('id_pesanan'), $p['id_pesanan']) ?>>#<?= e($p['kode_pesanan']) ?> - <?= e($p['jenis_layanan']) ?><?= $i === 0 ? ' (Pesanan Terakhir)' : '' ?></option><?php endforeach; ?>
          <option value="">Keluhan umum (tanpa nomor pesanan)</option></select></div>
      <div class="form-group"><label style="color:var(--ink)">Kendala yang Ditemukan <span class="req">*</span></label>
        <div class="grid g2" style="gap:10px"><?php foreach (KENDALA as $i => $kd): ?><label class="radio-card soft" style="margin:0"><input type="radio" name="kendala" value="<?= e($kd) ?>" <?= checked(old('kendala', KENDALA[0]), $kd) ?>> <?= e($kd) ?></label><?php endforeach; ?></div></div>
      <div class="form-group"><label style="color:var(--ink)">Ceritakan Kendala Anda <span class="req">*</span></label><textarea name="isi_keluhan" class="soft-input" rows="3" required minlength="10" placeholder="Contoh: Baju kemeja putih kerahnya masih berkerut, atau selimut kurang wangi..."><?= e(old('isi_keluhan')) ?></textarea></div>
      <div class="form-group"><label style="color:var(--ink)">Foto Pakaian / Nota <span class="muted" style="font-weight:500">(Opsional)</span></label>
        <label class="dropzone" style="padding:14px;border-radius:999px"><input type="file" name="foto" accept="image/jpeg,image/png,image/webp"><span class="flex gap-sm" style="justify-content:center;font-size:12px;font-weight:600;color:var(--ink)"><?= icon('image', 16, 'pink') ?> Klik untuk lampirkan foto pakaian yang bermasalah</span><span class="pink" style="font-size:11.5px" data-filename></span></label></div>
      <button class="btn btn-primary btn-block btn-pill btn-lg"><?= icon('send') ?> Kirim Keluhan ke Kasir</button>
      <p class="text-center mt-1" style="font-size:11px;font-weight:600;color:var(--ink)">Pesan Anda langsung masuk ke Kasir Regar's Laundry <?= e(app('alamat')) ?></p>
    </form>
  </section>
</div>
<?php clear_old(); app_end();
