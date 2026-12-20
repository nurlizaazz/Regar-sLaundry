<?php
/**
 * Data Pelanggan (revisi 1 & 8):
 * - tambah pelanggan = sekaligus membuat akun dengan password sementara (wajib diganti saat login pertama);
 * - cek duplikasi nomor HP & email; pelanggan lama tanpa akun bisa dibuatkan akun;
 * - reset password sementara; nonaktifkan / aktifkan akun dengan konfirmasi (riwayat tetap tersimpan).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once APP_ROOT . '/includes/akun.php';
require_login('admin');

if (is_post()) {
    csrf_check();
    $aksi = input('aksi');
    $id = (int)input('id_pelanggan');
    $nama = trim((string)input('nama_pelanggan')); $hp = trim((string)input('no_hp')); $alamat = trim((string)input('alamat')); $email = strtolower(trim((string)input('email')));
    $back = match ($aksi) { 'edit' => 'admin/pelanggan.php?edit=' . $id, 'tambah' => 'admin/pelanggan.php?tambah=1', default => 'admin/pelanggan.php?lihat=' . $id };
    try {
        db()->beginTransaction();
        if ($aksi === 'tambah') {
            if ($err = validasi_pelanggan($nama, $hp, $email)) throw new RuntimeException(implode(' ', $err));
            $akun = buat_akun_pelanggan($nama, $hp, $email, $alamat, user_id());
            db()->commit();
            tampilkan_info_akun_sekali($akun, $nama, $email, $hp);
            clear_old();
            redirect('admin/pelanggan.php?lihat=' . $akun['id_pelanggan']);
        }

        $pl = q_row('SELECT pl.*, u.email, u.status_akun FROM pelanggan pl LEFT JOIN users u ON u.id_user = pl.id_user WHERE pl.id_pelanggan = ? FOR UPDATE', [$id]);
        if (!$pl) throw new RuntimeException('Pelanggan tidak ditemukan.');
        $idUser = $pl['id_user'] ? (int)$pl['id_user'] : null;

        if ($aksi === 'edit') {
            if ($err = validasi_pelanggan($nama, $hp, $email, $id, $idUser, (bool)$idUser)) throw new RuntimeException(implode(' ', $err));
            $hpN = normal_hp($hp);
            q('UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?', [$nama, $hpN, $alamat ?: null, $id]);
            if ($idUser) {
                q('UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ? WHERE id_user = ?', [$nama, $email, $hpN, $alamat ?: null, $idUser]);
                db()->commit();
            } elseif ($email !== '') {
                $akun = buat_akun_pelanggan($nama, $hp, $email, $alamat, user_id(), $id);
                db()->commit();
                tampilkan_info_akun_sekali($akun, $nama, $email, $hp);
            } else db()->commit();
            flash('success', 'Data pelanggan berhasil diperbarui.');
            clear_old();
            redirect('admin/pelanggan.php?lihat=' . $id);
        }

        if ($aksi === 'reset_password') {
            if (!$idUser) throw new RuntimeException('Pelanggan ini belum memiliki akun.');
            $pass = password_sementara();
            q('UPDATE users SET password_hash = ?, wajib_ganti_password = 1 WHERE id_user = ?', [password_hash($pass, PASSWORD_DEFAULT), $idUser]);
            simpan_password_sementara($idUser, $pass);
            db()->commit();
            tampilkan_info_akun_sekali(['id_pelanggan' => $id, 'id_user' => $idUser, 'password' => $pass], $pl['nama_pelanggan'], (string)$pl['email'], $pl['no_hp']);
            redirect('admin/pelanggan.php?lihat=' . $id);
        }

        if ($aksi === 'nonaktif' || $aksi === 'aktifkan') {
            $aktif = $aksi === 'aktifkan';
            q('UPDATE pelanggan SET status_aktif = ? WHERE id_pelanggan = ?', [$aktif ? 1 : 0, $id]);
            if ($idUser) q('UPDATE users SET status_akun = ?, dinonaktifkan_at = ? WHERE id_user = ?', [$aktif ? 'aktif' : 'nonaktif', $aktif ? null : now_str(), $idUser]);
            db()->commit();
            flash('success', $aktif ? "Akun {$pl['nama_pelanggan']} diaktifkan kembali." : "Akun {$pl['nama_pelanggan']} dinonaktifkan. Riwayat pesanan & transaksi tetap tersimpan.");
            redirect('admin/pelanggan.php?lihat=' . $id);
        }
        throw new RuntimeException('Aksi tidak dikenal.');
    } catch (RuntimeException $e) {
        if (db()->inTransaction()) db()->rollBack();
        keep_old();
        flash('danger', $e->getMessage());
        redirect($back);
    }
}

$sqlPel = "SELECT pl.*, u.email, u.created_at, u.status_akun, u.wajib_ganti_password,
    COALESCE(u.created_at COLLATE utf8mb4_general_ci, pl.dibuat_at COLLATE utf8mb4_general_ci, (SELECT MIN(tanggal_pesan) COLLATE utf8mb4_general_ci FROM pesanan p WHERE p.id_pelanggan = pl.id_pelanggan)) AS terdaftar,
    (SELECT COUNT(*) FROM pesanan p WHERE p.id_pelanggan = pl.id_pelanggan) AS jml_pesanan
    FROM pelanggan pl LEFT JOIN users u ON u.id_user = pl.id_user";

$cari = get('q'); $fStatus = get('status');
$w = []; $params = [];
if ($cari !== '') { $w[] = '(pl.nama_pelanggan LIKE ? OR pl.no_hp LIKE ? OR u.email LIKE ?)'; array_push($params, "%$cari%", "%$cari%", "%$cari%"); }
if ($fStatus === 'aktif') $w[] = 'pl.status_aktif = 1 AND pl.id_user IS NOT NULL';
elseif ($fStatus === 'nonaktif') $w[] = 'pl.status_aktif = 0';
elseif ($fStatus === 'tanpa_akun') $w[] = 'pl.id_user IS NULL AND pl.status_aktif = 1';
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$total = (int)q_val("SELECT COUNT(*) FROM pelanggan pl LEFT JOIN users u ON u.id_user = pl.id_user $where", $params);
$pg = paginate($total, 10);
$rows = q_all("$sqlPel $where ORDER BY pl.id_pelanggan DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$totalPel = (int)q_val('SELECT COUNT(*) FROM pelanggan WHERE status_aktif = 1');
$nNonaktif = (int)q_val('SELECT COUNT(*) FROM pelanggan WHERE status_aktif = 0');
$nBaru = (int)q_val("SELECT COUNT(*) FROM ($sqlPel) t WHERE LEFT(t.terdaftar,7) = ?", [date('Y-m')]);

app_start('Data Pelanggan', 'pelanggan');
page_head('Data Pelanggan', "Kelola dan lihat informasi pelanggan yang terdaftar di Regar's Laundry.",
    '<a class="btn btn-primary btn-pill" href="' . e(url_with(['tambah' => 1])) . '">' . icon('plus') . ' Tambah Pelanggan</a>'); ?>

<div class="kpi-row three">
  <?= kpi('Total Pelanggan Aktif', (string)$totalPel, 'Pelanggan', 'users', 'pink', 'Tercatat aktif dalam database outlet', '') ?>
  <?= kpi('Pelanggan Baru Bulan Ini', (string)$nBaru, '', 'user-plus', 'blue', 'Mendaftar online &amp; dibuatkan admin', '') ?>
  <?= kpi('Akun Nonaktif', (string)$nNonaktif, '', 'shield', 'purple', 'Riwayat transaksi tetap tersimpan', '') ?>
</div>

<form class="filter-card" method="get"><div class="filter-bar">
  <div class="input-icon grow"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, nomor HP, atau email pelanggan..." onchange="this.form.submit()"></div>
  <select name="status" onchange="this.form.submit()">
    <option value="">Semua Status</option>
    <option value="aktif" <?= selected($fStatus, 'aktif') ?>>Akun Aktif</option>
    <option value="tanpa_akun" <?= selected($fStatus, 'tanpa_akun') ?>>Belum Punya Akun</option>
    <option value="nonaktif" <?= selected($fStatus, 'nonaktif') ?>>Nonaktif</option>
  </select>
  <a class="btn btn-light btn-icon" href="?" title="Reset"><?= icon('refresh', 16) ?></a>
</div></form>

<section class="card flush">
  <?= tbl_head('Daftar Pelanggan', 'Informasi pelanggan yang tercatat dalam sistem.') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>ID Pelanggan</th><th>Nama Pelanggan</th><th>Nomor HP</th><th>Email</th><th>Alamat</th><th>Status Akun</th><th class="text-center">Aksi</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">Data pelanggan tidak ditemukan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= (int)$r['status_aktif'] === 0 ? 'row-off' : '' ?>"><td class="id-pink"><?= kode_pel($r['id_pelanggan']) ?></td><td><b style="color:var(--ink)"><?= e($r['nama_pelanggan']) ?></b></td><td><?= e($r['no_hp']) ?></td>
          <td><?= e($r['email'] ?? '-') ?></td><td><?= e($r['alamat'] ?? '-') ?></td>
          <td><?= status_akun_pel($r) ?></td>
          <td class="text-center"><a class="btn-detail soft" href="<?= e(url_with(['lihat' => $r['id_pelanggan']])) ?>">Lihat<br>Detail</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?= render_pagination($pg, 'pelanggan') ?>
</section>

<?php
function status_akun_pel(array $r): string
{
    if ((int)$r['status_aktif'] === 0) return '<span class="status-dot off">Nonaktif</span>';
    if (!$r['id_user']) return '<span class="status-dot walk">Belum Punya Akun</span>';
    return '<span class="status-dot on">Aktif</span>' . ((int)$r['wajib_ganti_password'] === 1 ? '<br><small class="muted">Belum ganti password</small>' : '');
}

$close = url_close(['lihat', 'edit', 'tambah', 'nonaktif']);
$modalAkun = modal_info_akun(url_with(['tambah' => null, 'edit' => null]));
echo $modalAkun;

/* ---------- Modal Detail (tidak ditampilkan bersamaan dengan jendela password agar tidak menutupinya) ---------- */
if ($modalAkun === '' && ($id = (int)get('lihat', '0'))):
    $r = q_row("$sqlPel WHERE pl.id_pelanggan = ?", [$id]);
    if ($r): modal_start('', '', '', 'sm', $close); ?>
    <div class="modal-body" style="padding-top:0">
      <h3 style="font-size:19px;color:var(--ink);margin:-26px 0 16px">Detail Pelanggan</h3>
      <div class="big-avatar"><?= icon('user', 34) ?></div>
      <dl class="kv2">
        <dt>ID Pelanggan</dt><span class="c">:</span><dd class="mono"><?= kode_pel($r['id_pelanggan']) ?></dd>
        <dt>Nama Lengkap</dt><span class="c">:</span><dd><?= e($r['nama_pelanggan']) ?></dd>
        <dt>Nomor HP</dt><span class="c">:</span><dd><?= e($r['no_hp']) ?></dd>
        <dt>Email</dt><span class="c">:</span><dd><?= e($r['email'] ?? '-') ?></dd>
        <dt>Alamat</dt><span class="c">:</span><dd><?= e($r['alamat'] ?? '-') ?></dd>
        <dt>Tanggal Terdaftar</dt><span class="c">:</span><dd><?= e(tgl($r['terdaftar'], false, false)) ?></dd>
        <dt>Status Akun</dt><span class="c">:</span><dd><?= status_akun_pel($r) ?></dd>
        <dt>Jumlah Pesanan</dt><span class="c">:</span><dd><?= (int)$r['jml_pesanan'] ?> pesanan</dd>
      </dl>
      <?php if (!$r['id_user'] && (int)$r['status_aktif'] === 1): ?>
        <div class="m-note mt-2"><?= icon('info', 15) ?><span>Pelanggan ini belum memiliki akun. Klik <b>Edit Data</b>, isi email, lalu simpan untuk membuatkan akun dengan password sementara.</span></div>
      <?php endif; ?>
      <?php if ($r['id_user'] && (int)$r['status_aktif'] === 1 && (int)$r['wajib_ganti_password'] === 1):
        $passSem = baca_password_sementara((int)$r['id_user']); ?>
        <?php if ($passSem && get('pw') === '1'): ?>
          <div class="m-sec mt-2"><?= icon('key', 16) ?> Info Login Pelanggan</div>
          <?= kotak_info_akun(lengkapi_info_akun(['nama' => $r['nama_pelanggan'], 'email' => (string)$r['email'], 'no_hp' => $r['no_hp'], 'password' => $passSem])) ?>
          <a class="btn btn-cancel btn-block mt-1" href="<?= e(url_with(['pw' => null])) ?>"><?= icon('eye-off', 16) ?> Sembunyikan Password</a>
        <?php elseif ($passSem): ?>
          <a class="btn btn-primary btn-block mt-2" href="<?= e(url_with(['pw' => '1'])) ?>"><?= icon('eye', 16) ?> Lihat Password Sementara</a>
        <?php else: ?>
          <div class="m-note mt-2"><?= icon('info', 15) ?><span>Password sementara akun ini dibuat sebelum fitur lihat password tersedia. Tekan <b>Reset Password Sementara</b> untuk membuat yang baru.</span></div>
        <?php endif; ?>
      <?php elseif ($r['id_user'] && (int)$r['status_aktif'] === 1): ?>
        <div class="m-note mt-2"><?= icon('check-circle', 15) ?><span>Pelanggan sudah membuat password sendiri. Password pribadi pelanggan tidak dapat dilihat siapa pun; gunakan Reset bila pelanggan lupa.</span></div>
      <?php endif; ?>
      <?php if ($r['id_user'] && (int)$r['status_aktif'] === 1): ?>
        <form method="post" class="mt-2" data-confirm="Buat password sementara baru untuk <?= e($r['nama_pelanggan']) ?>? Password lama tidak berlaku lagi.">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="reset_password"><input type="hidden" name="id_pelanggan" value="<?= $id ?>">
          <button class="btn btn-light btn-block"><?= icon('refresh', 16) ?> Reset Password Sementara</button></form>
      <?php endif; ?>
    </div>
    <div class="modal-foot" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <a class="btn btn-primary btn-lg" href="<?= e(url_with(['lihat' => null, 'edit' => $id])) ?>"><?= icon('edit') ?> Edit Data</a>
      <?php if ((int)$r['status_aktif'] === 1): ?>
        <a class="btn btn-outline-danger btn-lg" href="<?= e(url_with(['lihat' => null, 'nonaktif' => $id])) ?>"><?= icon('minus-circle') ?> Nonaktifkan</a>
      <?php else: ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktifkan"><input type="hidden" name="id_pelanggan" value="<?= $id ?>"><button class="btn btn-success btn-lg btn-block"><?= icon('check-circle') ?> Aktifkan Kembali</button></form>
      <?php endif; ?>
      <a class="btn btn-cancel btn-lg" style="grid-column:1/-1" href="<?= e($close) ?>">Tutup</a>
    </div>
<?php modal_end(); endif; endif;

/* ---------- Modal Konfirmasi Nonaktifkan ---------- */
if ($id = (int)get('nonaktif', '0')):
    $r = q_row("$sqlPel WHERE pl.id_pelanggan = ?", [$id]);
    if ($r): modal_start('', '', '', 'sm', $close); ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="nonaktif"><input type="hidden" name="id_pelanggan" value="<?= $id ?>">
      <div class="modal-body text-center" style="padding-top:6px">
        <div class="warn-ic"><?= icon('alert', 30) ?></div>
        <h3 style="font-size:19px;color:var(--ink);margin:12px 0 6px">Nonaktifkan Akun Pelanggan?</h3>
        <p class="muted">Akun <b><?= e($r['nama_pelanggan']) ?></b> (<?= kode_pel($id) ?>) tidak dapat login dan tidak dapat membuat pesanan baru. Riwayat pesanan, transaksi, dan voucher <b>tetap tersimpan</b> dan akun dapat diaktifkan kembali kapan saja.</p>
      </div>
      <div class="modal-foot split"><a class="btn btn-cancel btn-lg" href="<?= e(url_with(['nonaktif' => null, 'lihat' => $id])) ?>">Batal</a><button class="btn btn-danger btn-lg"><?= icon('minus-circle') ?> Ya, Nonaktifkan</button></div>
    </form>
<?php modal_end(); endif; endif;

/* ---------- Modal Tambah / Edit ---------- */
$editId = (int)get('edit', '0');
if ($editId || get('tambah')):
    $r = $editId ? q_row("$sqlPel WHERE pl.id_pelanggan = ?", [$editId]) : null;
    $isEdit = (bool)$r;
    $emailWajib = !$isEdit || $r['id_user'];
    modal_start('', '', '', 'sm', $close); ?>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $isEdit ? 'edit' : 'tambah' ?>"><?php if ($isEdit): ?><input type="hidden" name="id_pelanggan" value="<?= $editId ?>"><?php endif; ?>
      <div class="modal-body" style="padding-top:0">
        <h3 style="font-size:19px;color:var(--ink);margin:-26px 0 2px"><?= $isEdit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan' ?></h3>
        <p class="muted mb-2"><?= $isEdit ? 'Perbarui informasi pelanggan.' : 'Buat akun untuk pelanggan yang datang langsung ke outlet.' ?></p>
        <div class="form-group"><label>Nama Lengkap <span class="req">*</span></label><input type="text" name="nama_pelanggan" data-rule="nama" value="<?= e(old('nama_pelanggan', $r['nama_pelanggan'] ?? '')) ?>" placeholder="Masukkan nama lengkap" minlength="3" maxlength="120" required></div>
        <div class="form-group"><label>Nomor HP/WhatsApp <span class="req">*</span></label><input type="tel" inputmode="tel" name="no_hp" pattern="[0-9+ -]{10,17}" value="<?= e(old('no_hp', $r['no_hp'] ?? '')) ?>" placeholder="Contoh: 081234567890" required></div>
        <div class="form-group"><label>Email <?= $emailWajib ? '<span class="req">*</span>' : '(isi untuk membuatkan akun)' ?></label><input type="email" name="email" value="<?= e(old('email', $r['email'] ?? '')) ?>" placeholder="Contoh: nama@gmail.com" <?= $emailWajib ? 'required' : '' ?>></div>
        <div class="form-group mb-0"><label>Alamat</label><textarea name="alamat" rows="2" maxlength="300" placeholder="Masukkan alamat pelanggan"><?= e(old('alamat', $r['alamat'] ?? '')) ?></textarea></div>
        <?php if (!$isEdit || !$r['id_user']): ?>
          <div class="m-note mt-2"><?= icon('shield', 15) ?><span>Sistem membuat <b>password sementara</b> yang aman. Pelanggan wajib menggantinya saat login pertama. Nomor HP dan email dicek agar tidak terjadi akun ganda.</span></div>
        <?php endif; ?>
      </div>
      <div class="modal-foot split"><a class="btn btn-cancel btn-lg" href="<?= e($isEdit ? url_with(['edit' => null, 'lihat' => $editId]) : $close) ?>">Batal</a><button class="btn btn-primary btn-lg"><?= icon('save') ?> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan &amp; Buat Akun' ?></button></div>
    </form>
<?php modal_end(); endif;
clear_old();
app_end();
