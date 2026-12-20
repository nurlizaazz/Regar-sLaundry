<?php
/** Notifikasi lonceng: pelanggan (tabel notifikasi) & staf (aktivitas sistem). */

function notif_seen_key(): string { return 'notif_seen_' . user_id(); }
function notif_seen(): int { return (int)($_COOKIE[notif_seen_key()] ?? 0); }

/** Aktivitas terbaru untuk admin/owner. */
function notif_staff(int $limit = 12): array
{
    $it = [];
    $pink = fn($k) => '<b class="pink">#' . e($k) . '</b>';
    foreach (q_all("SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_pesan, p.kanal_pesanan, pl.nama_pelanggan, l.jenis_layanan FROM pesanan p JOIN pelanggan pl USING (id_pelanggan) JOIN layanan l USING (id_layanan) ORDER BY p.id_pesanan DESC LIMIT 8") as $r) {
        $it[] = ['t' => $r['tanggal_pesan'], 'ic' => 'bag', 'tone' => 'pink', 'judul' => 'Pesanan Baru Masuk',
            'html' => '<b>' . e($r['nama_pelanggan']) . '</b> membuat pesanan ' . $pink($r['kode_pesanan']) . ($r['kanal_pesanan'] === 'online' ? ' melalui website.' : ' di outlet.'),
            'link' => role() === 'admin' ? url('admin/pesanan.php?lihat=' . $r['id_pesanan']) : url('owner/pesanan.php?lihat=' . $r['id_pesanan'])];
    }
    foreach (q_all("SELECT b.*, p.kode_pesanan, pl.nama_pelanggan FROM pembayaran b JOIN pesanan p USING (id_pesanan) JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE b.tanggal_bayar IS NOT NULL ORDER BY b.id_pembayaran DESC LIMIT 6") as $r) {
        $qrisOtomatis = !empty($r['gateway']);
        if ($qrisOtomatis && $r['status_pembayaran'] === 'terverifikasi' && $r['uji']) continue;   // transaksi uji tidak dilaporkan sebagai uang masuk
        if ($r['status_pembayaran'] === 'menunggu' && $qrisOtomatis) {
            continue;   // QRIS menunggu dibayar pelanggan: tidak perlu tindakan admin
        } elseif ($r['status_pembayaran'] === 'terverifikasi' && $qrisOtomatis) {
            $it[] = ['t' => $r['dibayar_at'] ?: $r['tanggal_bayar'], 'ic' => $r['metode_pembayaran'] === 'qris' ? 'qr' : 'bank', 'tone' => 'green', 'judul' => ($r['metode_pembayaran'] === 'qris' ? 'QRIS ' : 'Virtual Account ') . $r['kode_pesanan'] . ' Lunas Otomatis',
                'html' => '<b>' . e($r['nama_pelanggan']) . '</b> membayar ' . e(rupiah($r['jumlah_bayar'])) . ' via ' . e(metode_lengkap($r)) . '. Lunas otomatis dari payment gateway — pesanan bisa langsung diproses.',
                'link' => role() === 'admin' ? url('admin/pembayaran.php?detail=' . $r['id_pesanan']) : url('owner/transaksi.php?lihat=' . $r['id_pesanan'])];
        } elseif ($r['status_pembayaran'] === 'menunggu') {
            $it[] = ['t' => $r['tanggal_bayar'], 'ic' => 'wallet', 'tone' => 'pink', 'judul' => 'Bukti Pembayaran Masuk',
                'html' => '<b>' . e($r['nama_pelanggan']) . '</b> mengunggah bukti ' . e(strtolower(label_metode($r['metode_pembayaran']))) . ' untuk pesanan ' . $pink($r['kode_pesanan']) . '.',
                'link' => url('admin/pembayaran.php?verifikasi=' . $r['id_pesanan'])];
        } elseif ($r['status_pembayaran'] === 'terverifikasi') {
            $it[] = ['t' => $r['tanggal_bayar'], 'ic' => 'cash', 'tone' => 'green', 'judul' => 'Pembayaran ' . $r['kode_pesanan'] . ' Diterima',
                'html' => 'Pembayaran ' . e(metode_lengkap($r)) . ' ' . e(rupiah($r['jumlah_bayar'])) . ' telah lunas diverifikasi.',
                'link' => role() === 'admin' ? url('admin/pembayaran.php?detail=' . $r['id_pesanan']) : url('owner/transaksi.php?lihat=' . $r['id_pesanan'])];
        }
    }
    // Percobaan pembayaran yang perlu ditinjau (mis. dana masuk ganda → perlu refund, data gateway tidak cocok).
    foreach (q_all("SELECT c.*, p.kode_pesanan FROM percobaan_pembayaran c JOIN pesanan p USING (id_pesanan) WHERE c.perlu_tinjau = 1 ORDER BY c.id_percobaan DESC LIMIT 4") as $r) {
        $it[] = ['t' => $r['selesai_at'] ?: $r['dibuat_at'], 'ic' => 'alert', 'tone' => 'red', 'judul' => 'Pembayaran ' . $r['kode_pesanan'] . ' Perlu Ditinjau',
            'html' => e(nama_percobaan($r)) . ' ' . e(rupiah($r['nominal'])) . ': ' . e($r['alasan'] ?: 'periksa riwayat percobaan.'),
            'link' => role() === 'admin' ? url('admin/pembayaran.php?detail=' . $r['id_pesanan']) : url('owner/transaksi.php?lihat=' . $r['id_pesanan'])];
    }
    foreach (q_all("SELECT k.*, pl.nama_pelanggan FROM keluhan k JOIN pelanggan pl USING (id_pelanggan) ORDER BY k.id_keluhan DESC LIMIT 4") as $r) {
        $it[] = ['t' => $r['tanggal_keluhan'], 'ic' => 'message', 'tone' => 'pink', 'judul' => 'Keluhan Pelanggan',
            'html' => '<b>' . e($r['nama_pelanggan']) . '</b> mengirim keluhan: ' . e(mb_strimwidth($r['isi_keluhan'], 0, 50, '…')),
            'link' => role() === 'admin' ? url('admin/keluhan.php?lihat=' . $r['id_keluhan']) : null];
    }
    foreach (q_all("SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_selesai, p.status_pesanan, l.jenis_layanan FROM pesanan p JOIN layanan l USING (id_layanan) WHERE p.tanggal_selesai IS NOT NULL ORDER BY p.tanggal_selesai DESC LIMIT 4") as $r) {
        $diambil = $r['status_pesanan'] === 'Diambil';
        $it[] = ['t' => $r['tanggal_selesai'], 'ic' => $diambil ? 'truck' : 'sparkles', 'tone' => $diambil ? 'blue' : 'amber',
            'judul' => 'Pesanan ' . $r['kode_pesanan'] . ($diambil ? ' Telah Diambil' : ' Selesai!'),
            'html' => $diambil ? 'Pesanan telah diserahkan ke pelanggan.' : 'Paket ' . e($r['jenis_layanan']) . ' telah siap diambil/diantar.',
            'link' => role() === 'admin' ? url('admin/status.php?q=' . urlencode($r['kode_pesanan'])) : url('owner/pesanan.php?lihat=' . $r['id_pesanan'])];
    }
    usort($it, fn($a, $b) => (ts($b['t']) ?? 0) <=> (ts($a['t']) ?? 0));
    $seen = notif_seen();
    foreach ($it as &$i) $i['baru'] = (ts($i['t']) ?? 0) > $seen;
    return array_slice($it, 0, $limit);
}

/** @return array{0:int,1:string} [jumlah belum dibaca, html panel] */
function render_notif_dropdown(): array
{
    if (role() === 'pelanggan') {
        $pid = pelanggan_id();
        $rows = q_all('SELECT * FROM notifikasi WHERE id_pelanggan = ? ORDER BY id_notifikasi DESC LIMIT 4', [$pid]);
        $unread = (int)q_val('SELECT COUNT(*) FROM notifikasi WHERE id_pelanggan = ? AND status_baca = 0', [$pid]);
        $colors = ['#DB2777', '#16A34A', '#2563EB', '#8B5CF6'];
        $h = '<div class="dropdown-menu np-cust"><div class="np-head"><b>Notifikasi</b>' . ($unread ? '<span class="pill pink">' . $unread . ' Baru</span>' : '')
           . '<form method="post" action="' . url('notif_baca.php') . '" class="np-mark">' . csrf_field() . '<button>Tandai sudah dibaca</button></form></div>';
        if (!$rows) $h .= '<p class="muted pad">Belum ada notifikasi.</p>';
        foreach ($rows as $i => $n) {
            $h .= '<a class="np-row" href="' . url('pelanggan/pesanan.php?id=' . $n['id_pesanan']) . '"><i style="--c:' . $colors[$i % 4] . '"></i><div><div class="flex between"><b>' . e($n['judul']) . '</b><small class="' . ($n['status_baca'] ? 'muted' : 'pink') . '">' . e(waktu_lalu($n['tanggal_kirim'])) . '</small></div><p>' . e($n['pesan']) . '</p></div></a>';
        }
        return [$unread, $h . '<a class="np-open" href="' . url('pelanggan/notifikasi.php') . '">Buka Halaman Notifikasi ' . icon('arrow-right', 16) . '</a></div>'];
    }
    $items = notif_staff(12);
    $unread = count(array_filter($items, fn($i) => $i['baru']));
    $h = '<div class="dropdown-menu np-staff" data-notif><div class="np-staff-head"><span class="mh-ic">' . icon('bell', 22) . '</span><div><b>Notifikasi</b><small>Pantau aktivitas terbaru Regar\'s Laundry.</small></div></div>'
       . '<div class="np-tabs"><button type="button" class="on" data-tab="all">Semua (' . count($items) . ')</button><button type="button" data-tab="unread">Belum Dibaca (' . $unread . ')</button>'
       . '<form method="post" action="' . url('notif_baca.php') . '">' . csrf_field() . '<button class="np-mark2">' . icon('check', 14) . ' Tandai semua dibaca</button></form></div><div class="np-list">';
    if (!$items) $h .= '<p class="muted pad">Belum ada aktivitas.</p>';
    foreach ($items as $i => $n) {
        $tag = $n['link'] ? 'a href="' . e($n['link']) . '"' : 'div';
        $h .= '<' . $tag . ' class="np-card' . ($n['baru'] ? ' unread' : '') . ($i >= 5 ? ' more hidden' : '') . '"><span class="np-ic tone-' . $n['tone'] . '">' . icon($n['ic'], 18) . '</span><div><b>' . e($n['judul']) . '</b><p>' . $n['html'] . '</p><small>' . icon('calendar', 12) . ' ' . e(waktu_lalu($n['t'])) . '</small></div></' . explode(' ', $tag)[0] . '>';
    }
    $h .= '</div>' . (count($items) > 5 ? '<button type="button" class="np-more" data-more>Muat Lebih Banyak ' . icon('chevron-down', 14) . '</button>' : '') . '</div>';
    return [$unread, $h];
}
