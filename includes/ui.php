<?php
/** Komponen UI v2 yang mengikuti file desain Figma Regar's Laundry. */

function kode_pel($id): string { return 'PLG-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT); }
function kode_trx($id): string { return 'TRX-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

/** URL halaman saat ini dengan parameter diganti / dihapus (null = hapus). */
function url_with(array $set): string
{
    $q = $_GET;
    foreach ($set as $k => $v) { if ($v === null) unset($q[$k]); else $q[$k] = $v; }
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    return $path . ($q ? '?' . bangun_query($q) : '');
}
/** URL halaman ini tanpa parameter modal. */
function url_close(array $keys): string { return url_with(array_fill_keys($keys, null)); }

/* ---------- Status ---------- */
function grup_status(?string $s): array
{ $s ??= '';
    return match ($s) {
        'Menunggu' => ['Baru', 'blue'],
        'Diterima', 'Ditimbang', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Packing' => ['Diproses', 'amber'],
        'Selesai' => ['Selesai', 'green'],
        'Diambil' => ['Diambil', 'purple'],
        default => ['Dibatalkan', 'red'],
    };
}
function pill_status(?string $s, bool $detail = false): string
{ $s ??= '';
    [$label, $c] = grup_status($s);
    if ($detail && $label === 'Diproses') $label = $s;
    return '<span class="pill dot ' . $c . '">' . e($label) . '</span>';
}
function pill(string $label, string $color, string $icon = ''): string
{
    return '<span class="pill ' . $color . '">' . ($icon ? icon($icon, 12) : '') . e($label) . '</span>';
}
function sumber_badge(?string $kanal, bool $walkin = false): string
{ $kanal ??= '';
    return $kanal === 'online'
        ? '<span class="pill blue">' . icon('globe', 12) . 'Online</span>'
        : '<span class="pill pink">' . icon('store', 12) . ($walkin ? 'Langsung (Walk-in)' : 'Langsung') . '</span>';
}
function layanan_sub(array $p): string
{
    $kat = $p['kategori'] === 'ekspres' ? 'Ekspres 24 Jam' : 'Reguler';
    $cls = $p['kategori'] === 'ekspres' ? 'sub-amber' : (str_contains(strtolower($p['jenis_layanan']), 'gosok') ? 'sub-purple' : 'sub-pink');
    $txt = str_contains(strtolower($p['jenis_layanan']), 'gosok') && $p['kategori'] !== 'ekspres' ? 'Komplit Setrika' : 'Paket ' . $kat;
    return '<span class="' . $cls . '">' . $txt . ($p['berat_kg'] !== null ? ' (' . str_replace(' kg', ' kg', kg($p['berat_kg'])) . ')' : '') . '</span>';
}
function pill_bayar(?string $sb): string
{ $sb ??= '';
    return match ($sb) {
        'Lunas' => pill('Lunas', 'green', 'check-circle'),
        'Menunggu Verifikasi' => pill('Menunggu Verifikasi', 'amber', 'hourglass'),
        'Ditolak' => pill('Bukti Ditolak', 'red', 'x'),
        'Belum Bayar' => pill('Belum Lunas', 'red', 'clock'),
        default => pill($sb, 'gray'),
    };
}
function metode_badge(?string $m, ?array $row = null): string
{
    if (!$m) return '<span class="muted">-</span>';
    return match ($m) {
        'transfer' => '<span class="pill blue">' . icon('bank', 12) . e($row ? str_replace('Virtual Account', 'VA', metode_lengkap($row)) : 'Transfer Bank') . '</span>',
        'qris' => '<span class="pill purple">' . icon('qr', 12) . 'QRIS</span>',
        default => '<span class="pill pink">' . icon('cash', 12) . 'Tunai</span>',
    };
}

/* ---------- KPI ---------- */
function kpi(string $label, string $value, string $unit, string $icon, string $tone = 'pink', string $foot = '', string $footCls = ''): string
{
    return '<div class="kpi"><small>' . e($label) . '</small><div class="val"><b>' . $value . '</b>' . ($unit ? '<span>' . e($unit) . '</span>' : '') . '</div>'
        . ($foot ? '<em class="' . $footCls . '">' . $foot . '</em>' : '') . '<span class="kpi-ic tone-' . $tone . '">' . icon($icon, 20) . '</span></div>';
}
function kpi_left(string $label, string $value, string $icon, string $tone = 'pink'): string
{
    return '<div class="kpi left-ic"><span class="kpi-ic tone-' . $tone . '">' . icon($icon, 20) . '</span><div><small>' . e($label) . '</small><div class="val"><b>' . $value . '</b></div></div></div>';
}

function tbl_head(string $title, string $sub, bool $sync = true): string
{
    return '<div class="tbl-head"><div><h3>' . e($title) . '</h3><p>' . e($sub) . '</p></div>' . ($sync ? '<span class="sync">Sinkronisasi Real-time</span>' : '') . '</div>';
}

/* ---------- Modal (dirender server-side, terbuka otomatis) ---------- */
function modal_start(string $title, string $sub = '', string $icon = '', string $size = 'md', ?string $closeUrl = null, string $headCls = '', bool $roundX = false): void
{
    $x = $closeUrl !== null ? '<a class="modal-x' . ($roundX ? ' round' : '') . '" href="' . e($closeUrl) . '" aria-label="Tutup">' . icon('x', 18) . '</a>'
                            : '<button type="button" class="modal-x' . ($roundX ? ' round' : '') . '" data-modal-close aria-label="Tutup">' . icon('x', 18) . '</button>';
    echo '<div class="modal open"><div class="modal-box ' . e($size) . '">';
    if ($title !== '') {
        echo '<div class="modal-head ' . e($headCls) . '">' . ($icon ? '<span class="mh-ic">' . icon($icon, 22) . '</span>' : '') . '<div><h3>' . e($title) . '</h3>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . $x . '</div>';
    } else {
        echo '<div style="display:flex;justify-content:flex-end;padding:16px 18px 0">' . $x . '</div>';
    }
}
function modal_end(): void { echo '</div></div>'; }

function burst(string $icon = 'check'): string
{
    $c = ['#F472B6', '#FBBF24', '#DB2777', '#FBBF24', '#F472B6', '#DB2777'];
    $pos = [[4, 30, -30], [12, 6, 20], [84, 8, -20], [92, 40, 30], [6, 70, 15], [88, 76, -15]];
    $h = '<div class="burst">';
    foreach ($pos as $i => [$x, $y, $r]) $h .= '<i style="left:' . $x . '%;top:' . $y . '%;background:' . $c[$i] . ';transform:rotate(' . $r . 'deg)"></i>';
    return $h . '<span class="circle">' . icon($icon, 30) . '</span></div>';
}
function basket_art(): string
{
    return '<svg width="120" height="104" viewBox="0 0 120 104" aria-hidden="true"><path d="M28 10l3 6 6 1-5 4 1 6-5-3-5 3 1-6-5-4 6-1z" fill="#FBBF24"/><path d="M96 18l2.4 5 5.4.8-4 3.8 1 5.4-4.8-2.6-4.8 2.6 1-5.4-4-3.8 5.4-.8z" fill="#FBBF24"/>'
        . '<rect x="18" y="40" width="84" height="10" rx="5" fill="#F43F5E"/><path d="M24 50h72l-8 44a6 6 0 0 1-6 5H38a6 6 0 0 1-6-5z" fill="#F43F5E"/>'
        . '<g fill="#BE123C">' . implode('', array_map(fn($p) => '<rect x="' . $p[0] . '" y="' . $p[1] . '" width="9" height="5" rx="2.5"/>', [[38, 60], [52, 60], [66, 60], [80, 60], [44, 72], [58, 72], [72, 72], [50, 84], [64, 84]])) . '</g>'
        . '<circle cx="60" cy="30" r="13" fill="#22C55E"/><path d="m54 30 4 4 8-8" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/** Isi modal rincian biaya (dipakai admin & pelanggan). */
function rincian_biaya_body(array $p, array $detail): string
{
    $rb = berat_pesanan($p); $paket = $rb['tabung'];
    $harga = (int)($p['harga_dasar'] ?? $p['harga_paket']);
    $h = '<div class="head-grid"><div><small>ID Pesanan</small><b>#' . e($p['kode_pesanan']) . '</b></div><div><small>Nama Pelanggan</small><b>' . e($p['nama_pelanggan']) . '</b></div>'
       . '<div><small>Jenis Layanan</small><b class="pink" style="font-size:13px">' . e($p['jenis_layanan']) . ' · ' . ucfirst($p['kategori']) . '</b></div><div><small>Berat Aktual (Penimbangan)</small><b style="font-size:13px">' . kg($p['berat_kg']) . ' <span class="green">(' . $paket . ' Tabung)</span></b></div></div>';
    $h .= '<div class="label label-up">Rincian Biaya:</div>';
    $h .= '<div class="cost-line"><div><b>Paket ' . e($p['jenis_layanan']) . '</b><small>' . $paket . ' Tabung (≤' . (float)$p['berat_maks_kg'] . ' kg/tabung) @ ' . rupiah($harga) . '</small></div><strong>' . rupiah($harga * $paket) . '</strong></div>';
    if ($rb['biaya_lebih'] > 0) {
        $unit = intdiv($rb['biaya_lebih'], max(1, (int)app('tarif_lebih_per_100g', 2000)));
        $h .= '<div class="cost-line"><div><b>Kelebihan Berat</b><small>' . $unit . ' × 0,1 kg @ ' . rupiah(app('tarif_lebih_per_100g', 2000)) . ' (lebih dari ' . kg($paket * (float)$p['berat_maks_kg']) . ')</small></div><strong>' . rupiah($rb['biaya_lebih']) . '</strong></div>';
    }
    foreach ($detail as $d) {
        $h .= '<div class="cost-line"><div><b>' . e($d['nama_biaya']) . '</b><small>' . (int)$d['jumlah'] . ' ' . e($d['satuan']) . ' @ ' . rupiah($d['harga_satuan']) . '/' . e($d['satuan']) . '</small></div><strong>' . rupiah($d['subtotal_biaya']) . '</strong></div>';
    }
    if ((int)$p['diskon'] > 0) {
        $h .= '<div class="cost-line sub"><b>Subtotal</b><strong>' . rupiah($p['subtotal']) . '</strong></div>';
        $h .= '<div class="cost-line voucher"><div><b class="flex gap-sm">' . icon('ticket', 16, 'green') . ' Voucher Cuci Gratis <span class="pill green" style="padding:1px 8px;font-size:10px">Diterapkan</span></b><small>Potongan 1 tabung harga dasar (' . e($p['kode_voucher'] ?? '') . ')</small></div><strong>− ' . rupiah($p['diskon']) . '</strong></div>';
    }
    $h .= '<div class="cost-total"><div><span class="t">' . ((int)$p['diskon'] > 0 ? 'Total Biaya' : 'Total Biaya Otomatis:') . '</span><small>' . ((int)$p['diskon'] > 0 ? 'Setelah potongan voucher' : 'Termasuk paket utama, kelebihan berat &amp; biaya tambahan') . '</small></div><b>' . rupiah($p['total_biaya']) . '</b></div>';
    if ((int)$p['diskon'] > 0 && (int)$p['total_biaya'] === 0) $h .= '<div class="m-note">' . icon('info', 15) . '<span>Voucher 1× Cuci Gratis diterapkan: pelanggan tidak dikenakan biaya (Rp 0).</span></div>';
    return $h;
}

/** Field alamat antar-jemput dengan pengecekan radius otomatis (SRS UC-05). */
function geo_field(string $name, ?string $value, string $label = 'Alamat Penjemputan / Pelanggan:'): string
{ $value ??= '';
    $r = (float)app('radius_maks_km');
    return '<div class="geo-box" data-geo data-api="' . e(url('api/jarak.php')) . '" data-radius="' . $r . '">'
        . '<label>' . e($label) . ' <span class="req">*</span></label>'
        . '<div class="geo-input"><input type="text" name="' . e($name) . '" value="' . e($value) . '" data-req="1" autocomplete="street-address" placeholder="Contoh: Jl. Pembangunan No. 93, Padang Bulan, Medan">'
        . '<button type="button" class="btn btn-light" data-geo-gps title="Gunakan lokasi saya saat ini">' . icon('map-pin', 16) . ' Lokasi Saya</button></div>'
        . '<input type="hidden" name="geo_src" value="alamat">'
        . '<div class="geo-status" data-geo-status><span class="gs-ic">' . icon('map-pin', 16) . '</span><div><b>Masukkan alamat untuk pengecekan radius otomatis</b><small>Sistem menghitung jarak alamat ke outlet. Antar-jemput hanya untuk radius maksimal ' . $r . ' KM.</small></div></div>'
        . '</div>';
}
