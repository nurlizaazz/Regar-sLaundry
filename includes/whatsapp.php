<?php
/**
 * Pengiriman pesan WhatsApp lewat Fonnte (https://fonnte.com) untuk kode OTP.
 * Bila wa_token di config/app.php kosong, aplikasi berjalan dalam MODE DEMO (pesan tidak dikirim).
 */
function wa_aktif(): bool { return trim((string)app('wa_token')) !== ''; }

/** Kirim pesan WA. $nomor format 08xx/62xx. Mengembalikan true bila diterima gateway. */
function kirim_wa(string $nomor, string $pesan): bool
{
    if (!wa_aktif()) return false;
    $target = normal_hp($nomor);
    if (str_starts_with($target, '0')) $target = '62' . substr($target, 1);
    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Authorization: ' . app('wa_token')],
        CURLOPT_POSTFIELDS => ['target' => $target, 'message' => $pesan, 'countryCode' => '62'],
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) { error_log('WA gagal: ' . $err); return false; }
    $j = json_decode((string)$res, true);
    if (!($j['status'] ?? false)) { error_log('WA ditolak: ' . $res); return false; }
    return true;
}

/** Samarkan nomor untuk ditampilkan: 0812****7890 */
function samarkan_hp(string $hp): string
{
    $d = normal_hp($hp);
    return strlen($d) > 8 ? substr($d, 0, 4) . str_repeat('*', strlen($d) - 8) . substr($d, -4) : $d;
}
