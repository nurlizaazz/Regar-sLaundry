<?php
/** Komponen tampilan pesanan yang dipakai ulang (tracker, rincian biaya). */

function render_tracker(array $p): string
{
    if ($p['status_pesanan'] === 'Dibatalkan') {
        return '<div class="tracker cancel"><div class="tr-step current"><span class="tr-dot" style="background:var(--red)">' . icon('x', 16) . '</span><b class="red">Pesanan Dibatalkan</b></div></div>';
    }
    $icons = ['Diterima' => 'check', 'Ditimbang' => 'scale', 'Dicuci' => 'washer', 'Dikeringkan' => 'wind', 'Disetrika' => 'iron', 'Packing' => 'box', 'Selesai' => 'truck'];
    $status = $p['status_pesanan'] === 'Diambil' ? 'Selesai' : $p['status_pesanan'];
    $alur = alur_layanan($p['jenis_layanan'] ?? null);
    $idxNow = array_search($status, $alur, true);
    $h = '<div class="tracker">';
    foreach (TRACKER as $key => $label) {
        if (!in_array($key, $alur, true)) continue;   // tahap yang tidak berlaku untuk layanan ini tidak ditampilkan
        if ($key === 'Packing' && !in_array('Disetrika', $alur, true) && str_contains(strtolower((string)($p['jenis_layanan'] ?? '')), 'lipat')) $label = 'Lipat & Packing';
        if ($key === 'Disetrika') $label = 'Setrika';
        $idx = array_search($key, $alur, true);
        $cls = $idx < $idxNow ? 'done' : ($idx === $idxNow ? 'current' : '');
        if ($p['status_pesanan'] === 'Diambil') $cls = 'done';
        $ic = $cls === 'done' ? 'check' : $icons[$key];
        $sub = $cls === 'current' ? 'Proses' : ($cls === 'done' ? 'Selesai' : 'Menunggu');
        $h .= '<div class="tr-step ' . $cls . '"><span class="tr-dot">' . icon($ic, 16) . '</span><b>' . e($label) . '</b><small>' . $sub . '</small></div>';
    }
    return $h . '</div>';
}

/**
 * Baris rincian biaya (dipakai tampilan web dan Nota PDF agar isinya selalu sama).
 * Setiap baris: ['l' => label, 'v' => nilai teks, 'hijau' => bool]
 */
function rincian_biaya_baris(array $p, array $detail): array
{
    $b = [];
    if ($p['total_biaya'] === null) {
        $b[] = ['l' => $p['jenis_layanan'] . ' (' . ucfirst($p['kategori']) . ', per paket maks ' . kg($p['berat_maks_kg']) . ')', 'v' => rupiah($p['harga_paket'])];
    } else {
        $rb = berat_pesanan($p); $paket = $rb['tabung'];
        $b[] = ['l' => 'Biaya Layanan: ' . $p['jenis_layanan'] . ' (' . kg($p['berat_kg']) . ' · ' . $paket . ' tabung × ' . rupiah($p['harga_dasar']) . ')', 'v' => rupiah($p['harga_dasar'] * $paket)];
        if ($rb['biaya_lebih'] > 0) {
            $unit = intdiv($rb['biaya_lebih'], max(1, (int)app('tarif_lebih_per_100g', 2000)));
            $b[] = ['l' => 'Kelebihan Berat (' . $unit . ' × 0,1 kg × ' . rupiah(app('tarif_lebih_per_100g', 2000)) . ')', 'v' => '+ ' . rupiah($rb['biaya_lebih'])];
        }
    }
    foreach ($detail as $d) {
        $b[] = ['l' => $d['nama_biaya'] . ' (' . (int)$d['jumlah'] . ' ' . $d['satuan'] . ' × ' . rupiah($d['harga_satuan']) . ')', 'v' => '+ ' . rupiah($d['subtotal_biaya'])];
    }
    $b[] = ['l' => 'Kecepatan ' . ucfirst($p['kategori']) . ' (' . (int)$p['estimasi_hari'] . ' hari)', 'v' => 'Termasuk'];
    $b[] = ['l' => label_pengantaran($p['jenis_pengantaran']) . ($p['jarak_km'] !== null ? ' (' . rtrim(rtrim(number_format((float)$p['jarak_km'], 2, ',', ''), '0'), ',') . ' km)' : ''), 'v' => 'GRATIS', 'hijau' => true];
    if ((int)$p['diskon'] > 0) $b[] = ['l' => 'Voucher ' . ($p['kode_voucher'] ?? '') . ' (gratis 1 tabung)', 'v' => '− ' . rupiah($p['diskon']), 'hijau' => true];
    return $b;
}

function render_rincian_biaya(array $p, array $detail): string
{
    $h = '<ul class="rincian">';
    foreach (rincian_biaya_baris($p, $detail) as $r)
        $h .= '<li><span>' . e($r['l']) . '</span><b' . (!empty($r['hijau']) ? ' class="green"' : '') . '>' . e($r['v']) . '</b></li>';
    return $h . '</ul>';
}
