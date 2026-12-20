<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('pelanggan');
$pid = pelanggan_id();

$total = (int)q_val('SELECT COUNT(*) FROM notifikasi WHERE id_pelanggan = ?', [$pid]);
$pg = paginate($total, 12);
$rows = q_all("SELECT n.*, p.kode_pesanan FROM notifikasi n LEFT JOIN pesanan p ON p.id_pesanan = n.id_pesanan WHERE n.id_pelanggan = ? ORDER BY n.id_notifikasi DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", [$pid]);
$siap = (int)q_val("SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = ? AND status_pesanan = 'Selesai'", [$pid]);
// Tandai dibaca setelah halaman dibuka
q('UPDATE notifikasi SET status_baca = 1 WHERE id_pelanggan = ?', [$pid]);

/** Gaya kartu notifikasi berdasarkan judul. */
function gaya_notif(string $judul): array
{
    $j = strtolower($judul);
    return match (true) {
        str_contains($j, 'selesai') && !str_contains($j, 'packing') => ['check-circle', 'green', 'Siap Diambil'],
        str_contains($j, 'diambil') => ['check-circle', 'gray', 'Selesai'],
        str_contains($j, 'packing') => ['box', 'amber', 'Selesai Packing'],
        str_contains($j, 'setrika') || str_contains($j, 'dicuci') || str_contains($j, 'pengeringan') => ['washer', 'purple', 'Diproses'],
        str_contains($j, 'ditimbang') => ['scale', 'blue', 'Ditimbang'],
        str_contains($j, 'pembayaran') || str_contains($j, 'bukti') => ['wallet', 'purple', 'Pembayaran'],
        str_contains($j, 'voucher') => ['gift', 'amber', 'Voucher'],
        str_contains($j, 'batal') || str_contains($j, 'ditolak') => ['alert', 'red', 'Perlu Tindakan'],
        str_contains($j, 'keluhan') => ['message', 'blue', 'Keluhan'],
        default => ['bell', 'pink', 'Pesanan'],
    };
}
$grup = [];
foreach ($rows as $n) {
    $d = date('Y-m-d', ts($n['tanggal_kirim']) ?? time());
    $g = $d === date('Y-m-d') ? 'Hari Ini' : ($d === date('Y-m-d', strtotime('-1 day')) ? 'Kemarin' : 'Sebelumnya');
    $grup[$g][] = $n;
}

app_start('Pusat Notifikasi', 'dashboard'); ?>
<a class="flex gap-sm" style="font-weight:600;font-size:13px;margin-bottom:8px" href="<?= url('pelanggan/dashboard.php') ?>"><?= icon('arrow-left', 15) ?> Kembali ke Dashboard</a>
<?php page_head('Pusat Notifikasi', 'Pantau pemberitahuan status penyelesaian cucian pakaian Anda secara real-time.'); ?>
<div class="card flex between wrap" style="padding:16px 20px">
  <div class="flex"><span class="stat-ic tone-pink" style="width:40px;height:40px"><?= icon('bell', 18) ?></span><div><b style="color:var(--ink)">Ringkasan Notifikasi</b> <span class="pill pink" style="font-size:10px;padding:2px 8px"><?= $total ?> Pemberitahuan</span><br><small class="muted">Semua notifikasi berfokus pada pembaruan tahap proses &amp; penyelesaian cucian pakaian Anda.</small></div></div>
  <?php if ($siap): ?><span class="pill green dot"><?= $siap ?> Cucian Siap Diambil/Diantar</span><?php endif; ?>
</div>
<?php if (!$rows): ?><div class="card empty"><?= icon('bell', 44) ?><p>Belum ada notifikasi.</p></div><?php endif; ?>
<?php foreach ($grup as $g => $items): ?>
  <div class="flex between" style="margin:18px 4px 10px"><b class="label-up" style="font-size:11px;color:var(--ink);letter-spacing:.06em"><?= $g ?> <span class="pink">•</span></b><small class="muted"><?= count($items) ?> notifikasi</small></div>
  <?php foreach ($items as $i => $n): [$ic, $c, $tag] = gaya_notif($n['judul']); ?>
    <div class="notif-card <?= $g === 'Hari Ini' ? 'accent-' . $c : '' ?>">
      <span class="stat-ic tone-<?= $c === 'gray' ? 'navy' : $c ?>" style="width:40px;height:40px"><?= icon($ic, 19) ?></span>
      <div style="flex:1"><b><?= e($n['judul']) ?></b> <span class="pill <?= $c ?>" style="font-size:10px;padding:2px 8px"><?= e($tag) ?></span>
        <p><?= e($n['pesan']) ?></p>
        <small><b style="color:var(--ink)">Order #<?= e($n['kode_pesanan'] ?? '-') ?></b> • <span class="muted"><?= e($g === 'Sebelumnya' ? tgl($n['tanggal_kirim']) . ' WIB' : ($g === 'Kemarin' ? 'Kemarin, ' . jam($n['tanggal_kirim']) : waktu_lalu($n['tanggal_kirim']))) ?></span></small></div>
      <a class="nc-link" href="<?= url('pelanggan/pesanan.php?id=' . $n['id_pesanan']) ?>">Lihat Detail Pesanan →</a>
    </div>
  <?php endforeach; ?>
<?php endforeach; ?>
<?php if ($rows): ?><div style="border-top:1px solid var(--line);margin-top:16px"><?= render_pagination($pg, 'notifikasi') ?></div><?php endif; ?>
<?php app_end();
