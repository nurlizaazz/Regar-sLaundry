<?php
/** Logika bisnis Regar's Laundry: status, harga, notifikasi, loyalitas, voucher. */

const ALUR_STATUS = ['Menunggu', 'Diterima', 'Ditimbang', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Packing', 'Selesai', 'Diambil'];
const SEMUA_STATUS = ['Menunggu', 'Diterima', 'Ditimbang', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Packing', 'Selesai', 'Diambil', 'Dibatalkan'];

/** Langkah yang ditampilkan di tracker pelanggan. */
const TRACKER = [
    'Diterima'    => 'Diterima',
    'Ditimbang'   => 'Ditimbang',
    'Dicuci'      => 'Dicuci',
    'Dikeringkan' => 'Pengeringan',
    'Disetrika'   => 'Setrika & Lipat',
    'Packing'     => 'Packing',
    'Selesai'     => 'Siap Diambil/Antar',
];

const PESAN_STATUS = [
    'Diterima'    => ['Pesanan diterima admin', 'Pesanan Anda sudah diterima dan akan segera diperiksa.'],
    'Ditimbang'   => ['Cucian telah ditimbang', ''],
    'Dicuci'      => ['Cucian sedang dicuci', 'Pakaian Anda sedang dicuci dengan 1 mesin khusus 1 pelanggan.'],
    'Dikeringkan' => ['Pengeringan', 'Cucian Anda sedang dalam proses pengeringan.'],
    'Disetrika'   => ['Setrika & lipat', 'Cucian Anda sedang disetrika dan dilipat dengan rapi.'],
    'Packing'     => ['Packing', 'Pakaian Anda sedang dipacking dengan rapi dan aman.'],
    'Selesai'     => ['Pesanan selesai', 'Cucian Anda sudah selesai dan siap diambil/diantar.'],
    'Diambil'     => ['Pesanan diambil', 'Terima kasih! Pesanan telah diambil/diantar.'],
    'Dibatalkan'  => ['Pesanan dibatalkan', 'Pesanan Anda dibatalkan. Hubungi kasir bila ada pertanyaan.'],
];

/**
 * Tahapan pengerjaan sesuai jenis layanan (revisi 7):
 * - Cuci Kering            : Dicuci → Dikeringkan → Packing
 * - Cuci Kering Lipat      : Dicuci → Dikeringkan → Packing (dilipat saat packing)
 * - Cuci Kering Lipat & Gosok : Dicuci → Dikeringkan → Disetrika → Packing
 */
function alur_layanan(?string $jenis): array
{
    $gosok = str_contains(strtolower((string)$jenis), 'gosok') || str_contains(strtolower((string)$jenis), 'setrika');
    return $gosok
        ? ['Menunggu', 'Diterima', 'Ditimbang', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Packing', 'Selesai', 'Diambil']
        : ['Menunggu', 'Diterima', 'Ditimbang', 'Dicuci', 'Dikeringkan', 'Packing', 'Selesai', 'Diambil'];
}

/** Status berikutnya yang boleh dipilih admin (tidak boleh melompat / mundur). */
function status_berikutnya(array $p): ?string
{
    $alur = alur_layanan($p['jenis_layanan'] ?? null);
    $i = array_search($p['status_pesanan'], $alur, true);
    if ($i === false || $i >= count($alur) - 1) return null;
    $next = $alur[$i + 1];
    return $next === 'Ditimbang' ? null : $next;   // Ditimbang hanya lewat menu Pemeriksaan & Penimbangan
}

function status_badge(?string $s): string
{ $s ??= '';
    $cls = [
        'Menunggu' => 'warning', 'Diterima' => 'info', 'Ditimbang' => 'info', 'Dicuci' => 'purple',
        'Dikeringkan' => 'purple', 'Disetrika' => 'purple', 'Packing' => 'pink', 'Selesai' => 'success',
        'Diambil' => 'muted', 'Dibatalkan' => 'danger',
        'menunggu' => 'warning', 'terverifikasi' => 'success', 'ditolak' => 'danger',
        'tersedia' => 'success', 'digunakan' => 'muted', 'kedaluwarsa' => 'danger',
        'diajukan' => 'warning', 'diproses' => 'info', 'selesai' => 'success',
        'online' => 'info', 'langsung' => 'pink', 'Belum Bayar' => 'warning', 'Lunas' => 'success',
    ][$s] ?? 'muted';
    $label = ['terverifikasi' => 'Lunas', 'menunggu' => 'Menunggu Verifikasi', 'online' => 'Online', 'langsung' => 'Langsung'][$s] ?? ucfirst($s);
    return '<span class="badge badge-' . $cls . '">' . e($label) . '</span>';
}

function label_layanan(array $p): string
{
    return ($p['jenis_layanan'] ?? '-') . ' · ' . ucfirst($p['kategori'] ?? '');
}
function label_pengantaran(?string $j): string { $j ??= ''; return $j === 'antar_jemput' ? 'Antar-Jemput Kurir' : 'Antar Sendiri ke Outlet'; }
function label_metode(?string $m): string { return ['tunai' => 'Tunai di Kasir', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'][$m ?? ''] ?? ($m ?: '-'); }

/** Label metode lengkap dari baris pembayaran: "Virtual Account BCA", "Transfer Manual", "QRIS", "Tunai di Kasir". */
function metode_lengkap(?array $r): string
{
    if (!$r || empty($r['metode_pembayaran'])) return '-';
    if ($r['metode_pembayaran'] === 'transfer') {
        $bank = ['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'mandiri' => 'Mandiri'][$r['va_bank'] ?? ''] ?? null;
        return $bank ? "Virtual Account $bank" : (!empty($r['gateway']) ? 'Virtual Account' : 'Transfer Manual');
    }
    return label_metode($r['metode_pembayaran']);
}

function kode_pesanan_baru(): string
{
    do {
        $kode = 'REQ-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    } while (q_val('SELECT 1 FROM pesanan WHERE kode_pesanan = ?', [$kode]));
    return $kode;
}

/**
 * Rincian berat sesuai ketentuan mitra Regar Laundry:
 * - harga dasar berlaku s.d. 7 kg (1 tabung/paket);
 * - kelebihan < 1 kg di atas kelipatan 7 kg dikenakan Rp2.000 per 0,1 kg (dibulatkan ke atas);
 * - kelebihan >= 1 kg dihitung sebagai tabung berikutnya (contoh: 8 kg = 2 tabung).
 * Contoh 7,3 kg = 1 tabung + 3 × Rp2.000.
 * @return array{tabung:int, lebih_100g:int, biaya_lebih:int, lebih_kg:float}
 */
function rincian_berat(?float $berat, float $beratMaks = 7.0): array
{
    $tarif = (int)app('tarif_lebih_per_100g', 2000);
    $tol   = (int)round((float)app('toleransi_lebih_kg', 1.0) * 1000);
    $maksG = max(1, (int)round($beratMaks * 1000));
    $g = (int)round(max(0, (float)$berat) * 1000);
    if ($g <= $maksG) return ['tabung' => 1, 'lebih_100g' => 0, 'biaya_lebih' => 0, 'lebih_kg' => 0.0];
    $penuh = intdiv($g, $maksG);
    $sisa  = $g - $penuh * $maksG;
    if ($sisa === 0) return ['tabung' => $penuh, 'lebih_100g' => 0, 'biaya_lebih' => 0, 'lebih_kg' => 0.0];
    if ($sisa < $tol) {
        $unit = (int)ceil($sisa / 100);
        return ['tabung' => $penuh, 'lebih_100g' => $unit, 'biaya_lebih' => $unit * $tarif, 'lebih_kg' => $sisa / 1000];
    }
    return ['tabung' => $penuh + 1, 'lebih_100g' => 0, 'biaya_lebih' => 0, 'lebih_kg' => 0.0];
}

/** Jumlah tabung/paket (lihat rincian_berat). */
function jumlah_paket(?float $berat, float $beratMaks = 7.0): int
{
    return rincian_berat($berat, $beratMaks)['tabung'];
}

/** Rincian berat dari baris pesanan (memakai nilai tersimpan bila ada). */
function berat_pesanan(array $p): array
{
    $r = rincian_berat($p['berat_kg'] !== null ? (float)$p['berat_kg'] : null, (float)($p['berat_maks_kg'] ?? 7));
    if (isset($p['jumlah_tabung']) && $p['jumlah_tabung'] !== null) {
        $r['tabung'] = (int)$p['jumlah_tabung'];
        $r['biaya_lebih'] = (int)($p['biaya_kelebihan_berat'] ?? 0);
    }
    return $r;
}

/** Rincian biaya tambahan sebuah pesanan. */
function detail_biaya(int $idPesanan): array
{
    return q_all('SELECT d.*, b.nama_biaya, b.satuan FROM detail_biaya d JOIN biaya_tambahan b ON b.id_biaya = d.id_biaya WHERE d.id_pesanan = ? ORDER BY d.id_biaya', [$idPesanan]);
}

/**
 * Hitung ulang biaya pesanan: harga_dasar × paket + biaya tambahan − diskon voucher.
 * Dipanggil setelah pemeriksaan/penimbangan.
 */
function hitung_ulang_biaya(int $idPesanan): array
{
    $p = q_row('SELECT p.*, l.harga_paket, l.berat_maks_kg FROM pesanan p JOIN layanan l ON l.id_layanan = p.id_layanan WHERE p.id_pesanan = ?', [$idPesanan]);
    $rb = rincian_berat($p['berat_kg'] !== null ? (float)$p['berat_kg'] : null, (float)$p['berat_maks_kg']);
    $paket = $rb['tabung']; $biayaLebih = $rb['biaya_lebih'];
    $hargaDasar = (int)$p['harga_paket'];
    $tambahan = (int)q_val('SELECT COALESCE(SUM(subtotal_biaya),0) FROM detail_biaya WHERE id_pesanan = ?', [$idPesanan]);
    $subtotal = $hargaDasar * $paket + $biayaLebih + $tambahan;
    $diskon = $p['id_voucher'] ? min($hargaDasar, $subtotal) : 0;  // voucher = gratis 1 tabung (harga dasar)
    $total = max(0, $subtotal - $diskon);
    q('UPDATE pesanan SET harga_dasar = ?, jumlah_tabung = ?, biaya_kelebihan_berat = ?, subtotal = ?, diskon = ?, total_biaya = ? WHERE id_pesanan = ?',
        [$hargaDasar, $p['berat_kg'] !== null ? $paket : null, $biayaLebih, $subtotal, $diskon, $total, $idPesanan]);
    return compact('paket', 'biayaLebih', 'hargaDasar', 'tambahan', 'subtotal', 'diskon', 'total');
}

/** Estimasi harga sebelum ditimbang (dipakai di form pemesanan). */
function estimasi_biaya(int $hargaPaket, array $addon, bool $pakaiVoucher): array
{
    $tambahan = 0;
    foreach ($addon as $a) $tambahan += (int)$a['jumlah'] * (int)$a['harga_satuan'];
    $subtotal = $hargaPaket + $tambahan;
    $diskon = $pakaiVoucher ? $hargaPaket : 0;
    return ['subtotal' => $subtotal, 'diskon' => $diskon, 'total' => max(0, $subtotal - $diskon), 'tambahan' => $tambahan];
}

function kirim_notifikasi(int $idPelanggan, int $idPesanan, string $judul, string $pesan): void
{
    q('INSERT INTO notifikasi (id_pelanggan, id_pesanan, judul, pesan, tanggal_kirim, status_baca) VALUES (?,?,?,?,?,0)',
        [$idPelanggan, $idPesanan, $judul, $pesan, now_str()]);
}

function pastikan_loyalitas(int $idPelanggan): void
{
    if (!q_val('SELECT 1 FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [$idPelanggan])) {
        q('INSERT INTO loyalitas_pelanggan (id_pelanggan, total_pencucian, updated_at) VALUES (?,0,?)', [$idPelanggan, now_str()]);
    }
}

/**
 * Ubah status pesanan + kirim notifikasi + hitung stempel loyalitas saat Selesai.
 */
function ubah_status(int $idPesanan, string $status, ?int $idAdmin = null): void
{
    if ($status !== 'Dibatalkan') { ubah_status_isi($idPesanan, $status, $idAdmin); return; }
    // Pembatalan dijalankan di bawah kunci pembayaran yang sama dengan pembuatan QRIS/VA,
    // sehingga tidak ada transaksi baru yang terbentuk di antara pembatalan Midtrans dan perubahan status.
    require_once APP_ROOT . '/includes/qris.php';
    dengan_kunci_bayar($idPesanan, fn() => ubah_status_isi($idPesanan, $status, $idAdmin));
}

function ubah_status_isi(int $idPesanan, string $status, ?int $idAdmin): void
{
    if (!in_array($status, SEMUA_STATUS, true)) throw new InvalidArgumentException('Status tidak valid.');
    $p = q_row('SELECT * FROM pesanan WHERE id_pesanan = ?', [$idPesanan]);
    if (!$p) throw new InvalidArgumentException('Pesanan tidak ditemukan.');

    // Pesanan dibatalkan: QRIS/VA yang masih aktif dibatalkan DULU di Midtrans (melempar RuntimeException bila gagal
    // atau ternyata sudah dibayar — status pesanan tidak diubah).
    if ($status === 'Dibatalkan' && $p['status_pesanan'] !== 'Dibatalkan') {
        pembayaran_batal_karena_pesanan($idPesanan);
        if (q_val("SELECT 1 FROM pembayaran WHERE id_pesanan = ? AND status_pembayaran = 'terverifikasi'", [$idPesanan]))
            throw new RuntimeException('Pesanan yang sudah lunas tidak dapat dibatalkan.');
    }

    $set = 'status_pesanan = ?';
    $params = [$status];
    if ($idAdmin) { $set .= ', id_admin = COALESCE(id_admin, ?)'; $params[] = $idAdmin; }
    if ($status === 'Selesai' && !$p['tanggal_selesai']) { $set .= ', tanggal_selesai = ?'; $params[] = now_str(); }
    $params[] = $idPesanan;
    q("UPDATE pesanan SET $set WHERE id_pesanan = ?", $params);

    if (isset(PESAN_STATUS[$status]) && $status !== 'Ditimbang' && $p['status_pesanan'] !== $status) {
        [$judul, $pesan] = PESAN_STATUS[$status];
        kirim_notifikasi((int)$p['id_pelanggan'], $idPesanan, $judul, "Pesanan {$p['kode_pesanan']}: $pesan");
    }

    if (in_array($status, ['Selesai', 'Diambil'], true) && !$p['loyalitas_dihitung_at']) {
        tambah_stempel((int)$p['id_pelanggan'], $idPesanan, (bool)$p['id_voucher']);
    }

    // Voucher yang dipakai pesanan batal dikembalikan.
    if ($status === 'Dibatalkan' && $p['id_voucher']) {
        $kodeV = q_val('SELECT kode_voucher FROM voucher WHERE id_voucher = ?', [$p['id_voucher']]);
        q("UPDATE voucher SET status_voucher = 'tersedia', tanggal_digunakan = NULL WHERE id_voucher = ?", [$p['id_voucher']]);
        q("UPDATE pesanan SET id_voucher = NULL, diskon = 0, catatan_persetujuan = CONCAT(COALESCE(catatan_persetujuan, ''), ?) WHERE id_pesanan = ?",
            ["\n[Voucher $kodeV dikembalikan karena pesanan dibatalkan, " . date('d/m/Y H:i') . ']', $idPesanan]);
        kirim_notifikasi((int)$p['id_pelanggan'], $idPesanan, 'Voucher dikembalikan', "Voucher $kodeV dari pesanan {$p['kode_pesanan']} dikembalikan dan dapat dipakai lagi.");
    }
    // QRIS/bukti yang masih menunggu ikut dibatalkan agar tidak ada pembayaran untuk pesanan batal.
    if ($status === 'Dibatalkan') {
        q("UPDATE pembayaran SET status_pembayaran = 'ditolak', alasan_tolak = 'Pesanan dibatalkan' WHERE id_pesanan = ? AND status_pembayaran = 'menunggu'", [$idPesanan]);
        q("UPDATE percobaan_pembayaran SET status = 'dibatalkan', alasan = 'Pesanan dibatalkan', selesai_at = ? WHERE id_pesanan = ? AND gateway IS NULL AND status = 'menunggu'", [now_str(), $idPesanan]);
    }
}

/** Validasi perpindahan status oleh admin. Mengembalikan pesan error atau null. */
function cek_ubah_status(int $idPesanan, string $status): ?string
{
    $p = q_row('SELECT p.*, b.status_pembayaran, l.jenis_layanan FROM pesanan p JOIN layanan l ON l.id_layanan = p.id_layanan LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan WHERE p.id_pesanan = ?', [$idPesanan]);
    if (!$p) return 'Pesanan tidak ditemukan.';
    if (!in_array($status, SEMUA_STATUS, true)) return 'Status tidak valid.';
    if ($status === $p['status_pesanan']) return 'Status pesanan sudah ' . $status . '.';
    if (in_array($p['status_pesanan'], ['Diambil', 'Dibatalkan'], true)) return 'Pesanan sudah ' . strtolower($p['status_pesanan']) . ' dan tidak dapat diubah.';
    if ($status === 'Dibatalkan') {
        if ($p['status_pembayaran'] === 'terverifikasi') return 'Pesanan yang sudah lunas tidak dapat dibatalkan.';
        if (in_array($p['status_pesanan'], ['Selesai'], true)) return 'Pesanan yang sudah selesai tidak dapat dibatalkan.';
        return null;
    }
    $alur = alur_layanan($p['jenis_layanan']);
    if (!in_array($status, $alur, true)) return "Tahap $status tidak berlaku untuk layanan {$p['jenis_layanan']}.";
    if ($status === 'Ditimbang') return 'Status Ditimbang diisi otomatis melalui menu Pemeriksaan & Penimbangan.';
    $next = status_berikutnya($p);
    if ($status !== $next) {
        if ($p['status_pesanan'] === 'Diterima' || $p['berat_kg'] === null) return 'Timbang cucian terlebih dahulu melalui menu Pemeriksaan & Penimbangan.';
        return 'Tahapan tidak boleh dilewati. Status berikutnya untuk pesanan ini adalah ' . ($next ?? '-') . '.';
    }
    if ($status === 'Diambil' && $p['status_pembayaran'] !== 'terverifikasi') return 'Pesanan belum lunas. Selesaikan pembayaran sebelum diambil/diantar.';
    return null;
}

/** +1 stempel; tiap mencapai target stempel, terbitkan voucher cuci gratis. */
function tambah_stempel(int $idPelanggan, int $idPesanan, bool $pesananVoucher): void
{
    q('UPDATE pesanan SET loyalitas_dihitung_at = ? WHERE id_pesanan = ?', [now_str(), $idPesanan]);
    if ($pesananVoucher) return; // pesanan gratis tidak menambah stempel
    pastikan_loyalitas($idPelanggan);
    q('UPDATE loyalitas_pelanggan SET total_pencucian = total_pencucian + 1, updated_at = ? WHERE id_pelanggan = ?', [now_str(), $idPelanggan]);
    $total = (int)q_val('SELECT total_pencucian FROM loyalitas_pelanggan WHERE id_pelanggan = ?', [$idPelanggan]);
    if ($total >= app('target_stempel')) {
        q('UPDATE loyalitas_pelanggan SET total_pencucian = 0, updated_at = ? WHERE id_pelanggan = ?', [now_str(), $idPelanggan]);
        $kode = terbitkan_voucher($idPelanggan);
        kirim_notifikasi($idPelanggan, $idPesanan, 'Voucher cuci gratis!', "Selamat! Anda mengumpulkan " . app('target_stempel') . " stempel. Kode voucher: $kode (gratis 1 paket maks. 7 kg).");
    }
}

function terbitkan_voucher(int $idPelanggan): string
{
    do { $kode = 'GRATIS-' . strtoupper(bin2hex(random_bytes(3))); }
    while (q_val('SELECT 1 FROM voucher WHERE kode_voucher = ?', [$kode]));
    q("INSERT INTO voucher (id_pelanggan, kode_voucher, jenis_voucher, status_voucher, tanggal_terbit) VALUES (?,?, 'cuci_gratis', 'tersedia', ?)",
        [$idPelanggan, $kode, now_str()]);
    return $kode;
}

/** Status pembayaran ringkas untuk sebuah pesanan. */
function status_bayar(?array $bayar, array $pesanan): string
{
    if ($pesanan['total_biaya'] === null) return 'Belum Ditimbang';
    if (!$bayar) return 'Belum Bayar';
    return ['terverifikasi' => 'Lunas', 'menunggu' => 'Menunggu Verifikasi', 'ditolak' => 'Ditolak'][$bayar['status_pembayaran']];
}
function badge_bayar(?string $s): string
{ $s ??= '';
    $c = ['Lunas' => 'success', 'Menunggu Verifikasi' => 'warning', 'Ditolak' => 'danger', 'Belum Bayar' => 'pink', 'Belum Ditimbang' => 'muted'][$s] ?? 'muted';
    return '<span class="badge badge-' . $c . '">' . e($s) . '</span>';
}

/** Query dasar pesanan + pelanggan + layanan + pembayaran. */
function sql_pesanan(): string
{
    return 'SELECT p.*, pl.nama_pelanggan, pl.no_hp, pl.alamat AS alamat_pelanggan, l.jenis_layanan, l.kategori, l.harga_paket, l.estimasi_hari, l.berat_maks_kg,
                   b.id_pembayaran, b.status_pembayaran, b.metode_pembayaran, b.jumlah_bayar, b.tanggal_bayar, b.bukti_pembayaran, b.gateway, b.va_bank, b.status_gateway,
                   v.kode_voucher, u.nama AS nama_admin
            FROM pesanan p
            JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
            JOIN layanan l ON l.id_layanan = p.id_layanan
            LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
            LEFT JOIN voucher v ON v.id_voucher = p.id_voucher
            LEFT JOIN users u ON u.id_user = p.id_admin';
}

function bayar_dari_row(array $p): ?array
{
    return $p['id_pembayaran'] ? [
        'status_pembayaran' => $p['status_pembayaran'], 'metode_pembayaran' => $p['metode_pembayaran'],
        'jumlah_bayar' => $p['jumlah_bayar'], 'tanggal_bayar' => $p['tanggal_bayar'],
        'gateway' => $p['gateway'] ?? null, 'va_bank' => $p['va_bank'] ?? null,
    ] : null;
}

function estimasi_selesai(array $p): string
{
    $t = ts($p['tanggal_pesan']);
    if (!$t) return '-';
    $hari = (int)($p['estimasi_hari'] ?? 2);
    return tgl(date('Y-m-d H:i:s', $t + $hari * 86400));
}

/** Buat pesanan baru (dipakai pelanggan online & admin langsung). */
function buat_pesanan(array $d): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $kode = kode_pesanan_baru();
        q('INSERT INTO pesanan (kode_pesanan, id_pelanggan, id_admin, id_layanan, id_voucher, kanal_pesanan, tanggal_pesan, jenis_pengantaran, alamat_jemput, jarak_km, berat_kg, status_pesanan, persetujuan_layanan_at, catatan_persetujuan, diskon)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)', [
            $kode, $d['id_pelanggan'], $d['id_admin'] ?? null, $d['id_layanan'], $d['id_voucher'] ?? null,
            $d['kanal'], now_str(), $d['jenis_pengantaran'], $d['alamat_jemput'] ?? null, $d['jarak_km'] ?? null,
            $d['berat_kg'] ?? null, $d['status'] ?? 'Menunggu', null, $d['catatan'] ?: null,
        ]);
        $id = (int)$pdo->lastInsertId();
        foreach ($d['addon'] ?? [] as $idBiaya => $jumlah) {
            $jumlah = (int)$jumlah;
            if ($jumlah <= 0) continue;
            $tarif = q_val('SELECT tarif FROM biaya_tambahan WHERE id_biaya = ? AND status_aktif = 1', [$idBiaya]);
            if ($tarif === null) continue;
            q('INSERT INTO detail_biaya (id_pesanan, id_biaya, jumlah, harga_satuan) VALUES (?,?,?,?)', [$id, $idBiaya, $jumlah, $tarif]);
        }
        if (!empty($d['id_voucher'])) {
            // Voucher hanya bisa dipakai sekali: ubah status hanya bila masih 'tersedia'.
            $st = q("UPDATE voucher SET status_voucher = 'digunakan', tanggal_digunakan = ? WHERE id_voucher = ? AND id_pelanggan = ? AND status_voucher = 'tersedia'", [now_str(), $d['id_voucher'], $d['id_pelanggan']]);
            if ($st->rowCount() !== 1) throw new RuntimeException('Voucher sudah digunakan atau tidak tersedia.');
        }
        if (!empty($d['berat_kg'])) hitung_ulang_biaya($id);
        kirim_notifikasi((int)$d['id_pelanggan'], $id, 'Pesanan diterima', "Pesanan $kode berhasil dibuat dan menunggu pemeriksaan admin.");
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Simpan penimbangan & pemeriksaan oleh admin. */
function simpan_pemeriksaan(int $idPesanan, float $berat, string $catatan, array $addon, int $idAdmin): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('DELETE FROM detail_biaya WHERE id_pesanan = ?', [$idPesanan]);
        foreach ($addon as $idBiaya => $jumlah) {
            $jumlah = (int)$jumlah;
            if ($jumlah <= 0) continue;
            $tarif = q_val('SELECT tarif FROM biaya_tambahan WHERE id_biaya = ?', [$idBiaya]);
            if ($tarif === null) continue;
            q('INSERT INTO detail_biaya (id_pesanan, id_biaya, jumlah, harga_satuan) VALUES (?,?,?,?)', [$idPesanan, $idBiaya, $jumlah, $tarif]);
        }
        q('UPDATE pesanan SET berat_kg = ?, catatan_pemeriksaan = ?, id_admin = ? WHERE id_pesanan = ?', [$berat, $catatan, $idAdmin, $idPesanan]);
        $hasil = hitung_ulang_biaya($idPesanan);
        $p = q_row('SELECT * FROM pesanan WHERE id_pesanan = ?', [$idPesanan]);
        if (in_array($p['status_pesanan'], ['Menunggu', 'Diterima'], true)) {
            q("UPDATE pesanan SET status_pesanan = 'Ditimbang' WHERE id_pesanan = ?", [$idPesanan]);
        }
        // Pesanan gratis penuh (voucher) langsung lunas.
        if ($hasil['total'] === 0 && !q_val('SELECT 1 FROM pembayaran WHERE id_pesanan = ?', [$idPesanan])) {
            q("INSERT INTO pembayaran (id_pesanan, tanggal_bayar, metode_pembayaran, jumlah_bayar, status_pembayaran) VALUES (?,?, 'tunai', 0, 'terverifikasi')", [$idPesanan, now_str()]);
        }
        kirim_notifikasi((int)$p['id_pelanggan'], $idPesanan, 'Cucian telah ditimbang',
            'Pesanan ' . $p['kode_pesanan'] . ': berat ' . kg($berat) . ', total ' . rupiah($hasil['total']) . '. Silakan lakukan pembayaran.');
        $pdo->commit();
        return $hasil;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
