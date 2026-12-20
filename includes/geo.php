<?php
/**
 * Pengecekan jarak alamat ke outlet (SRS UC-05 / Batasan Sistem no. 7).
 * Alamat diubah menjadi koordinat dengan OpenStreetMap Nominatim, lalu jarak lurus (radius)
 * ke titik outlet dihitung dengan rumus Haversine.
 */

/** Jarak lurus dua titik koordinat dalam km. */
function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

function jarak_ke_outlet(float $lat, float $lng): float
{
    return round(haversine_km(outlet_lat(), outlet_lng(), $lat, $lng), 2);
}

/** Permintaan HTTP sederhana ke layanan peta (cURL bila ada, jika tidak file_get_contents). */
function geo_http(string $url): ?array
{
    $ua = "RegarsLaundry/1.0 (aplikasi laundry; " . (app('geocoder_email') ?: 'regar-laundry') . ')';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT => $ua, CURLOPT_HTTPHEADER => ['Accept-Language: id,en']]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) return null;
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: $ua\r\nAccept-Language: id,en\r\n"]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) return null;
    }
    $json = json_decode($body, true);
    return is_array($json) ? $json : null;
}

/** Cache sederhana berbasis file agar alamat yang sama tidak dicari berulang kali. */
function geo_cache(string $key, ?array $val = null): ?array
{
    $dir = APP_ROOT . '/storage';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $file = $dir . '/geocode_cache.json';
    $data = is_file($file) ? (json_decode((string)@file_get_contents($file), true) ?: []) : [];
    if ($val === null) return $data[$key] ?? null;
    $data[$key] = $val;
    if (count($data) > 500) $data = array_slice($data, -400, null, true);
    @file_put_contents($file, json_encode($data));
    return $val;
}

/**
 * Cari koordinat sebuah alamat. Pencarian dibatasi di sekitar outlet (kota Medan)
 * supaya nama jalan yang sama di kota lain tidak ikut terpilih.
 * @return array{lat:float,lng:float,label:string}|null
 */
function geocode_alamat(string $alamat): ?array
{
    $alamat = trim(preg_replace('/\s+/', ' ', $alamat));
    if (mb_strlen($alamat) < 5) return null;
    $key = 'a:' . mb_strtolower($alamat);
    if ($c = geo_cache($key)) return $c['lat'] === null ? null : $c;

    $lat = outlet_lat(); $lng = outlet_lng(); $d = 0.12; // ±13 km
    $viewbox = ($lng - $d) . ',' . ($lat + $d) . ',' . ($lng + $d) . ',' . ($lat - $d);
    $kota = app('kota') ?: 'Medan';
    $variasi = [$alamat];
    if (stripos($alamat, $kota) === false) $variasi[] = "$alamat, $kota";
    // Tanpa nomor rumah (nomor rumah sering tidak tercatat di peta)
    $tanpaNo = trim(preg_replace('/\b(no\.?|nomor)\s*\d+[a-z]?\b/i', '', $alamat), " ,.");
    if ($tanpaNo !== $alamat) $variasi[] = "$tanpaNo, $kota";

    foreach (array_unique($variasi) as $q) {
        $url = rtrim(app('geocoder_url'), '/') . '/search?' . http_build_query([
            'q' => $q, 'format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'id',
            'viewbox' => $viewbox, 'bounded' => 1, 'addressdetails' => 0,
        ]);
        $res = geo_http($url);
        if ($res === null) return ['error' => 'koneksi'];
        if (!empty($res[0]['lat'])) {
            return geo_cache($key, ['lat' => (float)$res[0]['lat'], 'lng' => (float)$res[0]['lon'], 'label' => (string)$res[0]['display_name']]);
        }
        usleep(1100000); // kebijakan Nominatim: maks. 1 permintaan per detik
    }
    geo_cache($key, ['lat' => null, 'lng' => null, 'label' => '']);
    return null;
}

/** Nama alamat dari koordinat (untuk tombol "Gunakan lokasi saya"). */
function reverse_geocode(float $lat, float $lng): string
{
    $key = 'r:' . round($lat, 5) . ',' . round($lng, 5);
    if ($c = geo_cache($key)) return $c['label'];
    $res = geo_http(rtrim(app('geocoder_url'), '/') . '/reverse?' . http_build_query(['lat' => $lat, 'lon' => $lng, 'format' => 'jsonv2', 'zoom' => 18]));
    $label = (string)($res['display_name'] ?? '');
    if ($label !== '') geo_cache($key, ['lat' => $lat, 'lng' => $lng, 'label' => $label]);
    return $label;
}

/**
 * Hasil cek jarak lengkap + simpan di sesi (dipakai ulang saat formulir dikirim).
 * @return array{ok:bool,status:string,jarak_km:?float,boleh:bool,label:string,pesan:string}
 */
function cek_jarak(string $alamat, ?float $lat = null, ?float $lng = null): array
{
    $radius = (float)app('radius_maks_km');
    if ($lat !== null && $lng !== null) {
        $label = reverse_geocode($lat, $lng);
        $src = 'gps';
    } else {
        $g = geocode_alamat($alamat);
        if (isset($g['error'])) return ['ok' => false, 'status' => 'error', 'jarak_km' => null, 'boleh' => false, 'label' => '', 'pesan' => 'Layanan peta tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.'];
        if (!$g) return ['ok' => false, 'status' => 'notfound', 'jarak_km' => null, 'boleh' => false, 'label' => '', 'pesan' => 'Alamat tidak ditemukan di peta. Tulis nama jalan lebih lengkap (mis. "Jl. Pembangunan No. 93, Medan") atau gunakan lokasi Anda saat ini.'];
        [$lat, $lng, $label, $src] = [$g['lat'], $g['lng'], $g['label'], 'alamat'];
    }
    $jarak = jarak_ke_outlet($lat, $lng);
    $boleh = $jarak <= $radius;
    $hasil = ['ok' => true, 'status' => $boleh ? 'dalam' : 'luar', 'jarak_km' => $jarak, 'boleh' => $boleh, 'label' => $label, 'lat' => $lat, 'lng' => $lng,
        'pesan' => $boleh ? 'Memenuhi Syarat Area Layanan Antar-Jemput' : 'Di Luar Area Layanan Antar-Jemput'];
    $_SESSION['geo_cek'][geo_key($alamat)] = $hasil + ['t' => time(), 'src' => $src];
    return $hasil;
}

function geo_key(string $alamat): string { return md5(mb_strtolower(trim(preg_replace('/\s+/', ' ', $alamat)))); }

/** Validasi di server saat pesanan disimpan: pakai hasil cek di sesi (≤30 menit) atau cek ulang. */
function validasi_jarak_server(string $alamat, string $src = 'alamat'): array
{
    if ($src === 'gps' && !empty($_SESSION['geo_gps']) && $_SESSION['geo_gps']['t'] > time() - 1800) return $_SESSION['geo_gps'];
    $c = $_SESSION['geo_cek'][geo_key($alamat)] ?? null;
    if ($c && $c['t'] > time() - 1800) return $c;
    return cek_jarak($alamat);
}

/** Koordinat outlet (pusat radius antar-jemput) — diatur di config/app.php atau config/lokal.php. */
function outlet_lat(): float { return (float)app('outlet_lat'); }
function outlet_lng(): float { return (float)app('outlet_lng'); }
