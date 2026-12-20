<?php
/** Endpoint AJAX: cek jarak alamat / lokasi GPS ke outlet. Hanya untuk pengguna yang login. */
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!user()) { http_response_code(401); echo json_encode(['ok' => false, 'pesan' => 'Silakan login.']); exit; }
$alamat = trim((string)($_POST['alamat'] ?? $_GET['alamat'] ?? ''));
$lat = isset($_POST['lat']) && is_numeric($_POST['lat']) ? (float)$_POST['lat'] : null;
$lng = isset($_POST['lng']) && is_numeric($_POST['lng']) ? (float)$_POST['lng'] : null;
if ($lat !== null && $lng !== null) {
    $r = cek_jarak('', $lat, $lng);
    // Lokasi GPS disimpan terpisah: tetap berlaku walau teks alamat kemudian dirapikan pelanggan.
    if ($r['ok']) $_SESSION['geo_gps'] = $r + ['t' => time(), 'src' => 'gps'];
} else {
    $r = cek_jarak($alamat);
}
$r['radius_km'] = (float)app('radius_maks_km');
unset($r['lat'], $r['lng']);
echo json_encode($r);
