<?php
/**
 * Struk pembayaran (revisi 3): satu sumber data untuk preview HTML, halaman cetak, dan PDF 80 mm.
 */

/** Data struk; null bila pesanan tidak ada atau belum lunas. */
function struk_data(int $idPesanan): ?array
{
    $p = q_row(sql_pesanan() . ' WHERE p.id_pesanan = ?', [$idPesanan]);
    if (!$p || $p['status_pembayaran'] !== 'terverifikasi') return null;
    $b = q_row('SELECT * FROM pembayaran WHERE id_pesanan = ?', [$idPesanan]);
    $rb = berat_pesanan($p);
    $harga = (int)($p['harga_dasar'] ?? $p['harga_paket']);
    $baris = [[$p['jenis_layanan'] . ' (' . $rb['tabung'] . ' tabung x ' . rupiah($harga) . ')', $harga * $rb['tabung']]];
    if ($rb['biaya_lebih'] > 0) {
        $unit = intdiv($rb['biaya_lebih'], max(1, (int)app('tarif_lebih_per_100g', 2000)));
        $baris[] = ['Kelebihan berat (' . $unit . ' x 0,1 kg)', $rb['biaya_lebih']];
    }
    foreach (detail_biaya($idPesanan) as $d) $baris[] = [$d['nama_biaya'] . ' (' . (int)$d['jumlah'] . ' ' . $d['satuan'] . ')', (int)$d['subtotal_biaya']];
    return [
        'p' => $p, 'b' => $b, 'tabung' => $rb['tabung'], 'harga' => $harga, 'baris' => $baris,
        'subtotal' => (int)$p['subtotal'], 'diskon' => (int)$p['diskon'], 'total' => (int)$b['jumlah_bayar'],
        'id_trx' => kode_trx((int)$p['id_pesanan']),
        'ref' => $b['gateway_transaksi_id'] ?? null,
        'tanggal' => $b['dibayar_at'] ?: $b['tanggal_bayar'],
    ];
}

/** Preview struk (tampilan kertas thermal 80 mm). */
function struk_html(array $s): string
{
    $p = $s['p']; $b = $s['b'];
    $r = fn($l, $v, $mono = true) => '<div class="rr"><span>' . e($l) . '</span><b' . ($mono ? ' class="mono"' : '') . '>' . $v . '</b></div>';
    $h = '<div class="receipt receipt-80" id="struk">'
       . '<img class="rc-logo" src="' . asset('img/logo.png') . '" alt="Regar\'s Laundry">'
       . '<h4>REGAR\'S LAUNDRY</h4><div class="rs">Struk Pembayaran Regar\'s Laundry</div>'
       . '<div class="rc-addr">' . e(app('alamat') . ', ' . app('kota')) . '<br>WA ' . e(app('telepon')) . '</div><hr>'
       . $r('ID Transaksi', e($s['id_trx']))
       . ($s['ref'] ? $r('Ref. QRIS', e($s['ref'])) : '')
       . $r('ID Pesanan', e($p['kode_pesanan']))
       . $r('Tanggal Transaksi', e(tgl($s['tanggal'])) . ' WIB') . '<hr>'
       . $r('Nama Pelanggan', e($p['nama_pelanggan']), false)
       . $r('Jenis Layanan', e($p['jenis_layanan']))
       . $r('Pilihan Layanan', e(ucfirst($p['kategori'])))
       . $r('Berat Aktual', e(kg($p['berat_kg'])))
       . $r('Jumlah Tabung', $s['tabung'] . ' Tabung')
       . $r('Harga Dasar', rupiah($s['harga']) . '/tabung') . '<hr>'
       . '<div class="rc-sec">Rincian Biaya</div>';
    foreach ($s['baris'] as [$l, $v]) $h .= '<div class="rr"><span class="mono sm">' . e($l) . '</span><b class="mono">' . rupiah($v) . '</b></div>';
    if ($s['diskon'] > 0) {
        $h .= '<div class="rr rc-sub"><span>Subtotal</span><b class="mono">' . rupiah($s['subtotal']) . '</b></div>'
            . '<div class="rr green"><span class="mono sm">Potongan voucher ' . e($p['kode_voucher'] ?? '') . '</span><b class="mono">-' . rupiah($s['diskon']) . '</b></div>';
    }
    $h .= '<div class="rc-total"><span>Total Pembayaran</span><b>' . rupiah($s['total']) . '</b></div><hr>'
        . $r('Metode Pembayaran', e(strtoupper(metode_lengkap($b))))
        . '<div class="rr"><span>Status Pembayaran</span>' . pill('Lunas', 'green') . '</div><hr>'
        . '<div class="rc-thanks">Terima kasih telah mempercayakan<br>cucian Anda kepada Regar\'s Laundry!</div>'
        . '<div class="rc-foot">Simpan struk ini sebagai bukti pembayaran yang sah.</div></div>';
    return $h;
}

/** Unduh struk sebagai PDF 80 mm. */
function struk_pdf(array $s): never
{
    require_once APP_ROOT . '/includes/pdf.php';
    $p = $s['p']; $b = $s['b'];
    $pdf = new StrukPdf(); $M = StrukPdf::M; $W = StrukPdf::W; $isi = $W - 2 * $M;
    $pdf->logo(30);
    $pdf->teks($M, $pdf->y + 9, "REGAR'S LAUNDRY", 12, 'CB', StrukPdf::INK, 'C', $isi); $pdf->y += 15;
    $pdf->teks($M, $pdf->y + 7, "Struk Pembayaran Regar's Laundry", 7.5, 'CB', StrukPdf::MUTED, 'C', $isi); $pdf->y += 11;
    $pdf->teks($M, $pdf->y + 7, app('alamat') . ', ' . app('kota'), 7, 'N', StrukPdf::MUTED, 'C', $isi); $pdf->y += 9;
    $pdf->teks($M, $pdf->y + 7, 'WA ' . app('telepon'), 7, 'N', StrukPdf::MUTED, 'C', $isi); $pdf->y += 13;
    $pdf->garis($pdf->y); $pdf->y += 6;
    $row = function (string $l, string $v, string $font = 'CB', array $c = StrukPdf::INK) use ($pdf, $M, $isi) {
        $lw = $pdf->lebar($l, 7.5, 'N') + 8;
        $vs = $pdf->bungkus($v, $isi - $lw, 7.5, $font);
        $pdf->teks($M, $pdf->y + 8, $l, 7.5, 'N', StrukPdf::MUTED);
        foreach ($vs as $i => $line) { $pdf->teks($M, $pdf->y + 8 + $i * 10, $line, 7.5, $font, $c, 'R', $isi); }
        $pdf->y += 10 * count($vs) + 2;
    };
    $row('ID Transaksi', $s['id_trx']);
    if ($s['ref']) $row('Ref. QRIS', $s['ref']);
    $row('ID Pesanan', $p['kode_pesanan']);
    $row('Tanggal', tgl($s['tanggal']) . ' WIB');
    $pdf->y += 2; $pdf->garis($pdf->y); $pdf->y += 6;
    $row('Nama Pelanggan', $p['nama_pelanggan'], 'B');
    $row('Jenis Layanan', $p['jenis_layanan']);
    $row('Pilihan Layanan', ucfirst($p['kategori']));
    $row('Berat Aktual', kg($p['berat_kg']));
    $row('Jumlah Tabung', $s['tabung'] . ' Tabung');
    $row('Harga Dasar', rupiah($s['harga']) . '/tabung');
    $pdf->y += 2; $pdf->garis($pdf->y); $pdf->y += 6;
    $pdf->teks($M, $pdf->y + 8, 'Rincian Biaya', 8, 'B'); $pdf->y += 13;
    foreach ($s['baris'] as [$l, $v]) {
        $vw = $pdf->lebar(rupiah($v), 7.5, 'CB') + 8;
        $ls = $pdf->bungkus($l, $isi - $vw, 7, 'C');
        foreach ($ls as $i => $line) $pdf->teks($M, $pdf->y + 8 + $i * 9, $line, 7, 'C', StrukPdf::INK);
        $pdf->teks($M, $pdf->y + 8, rupiah($v), 7.5, 'CB', StrukPdf::INK, 'R', $isi);
        $pdf->y += 9 * count($ls) + 3;
    }
    if ($s['diskon'] > 0) {
        $row('Subtotal', rupiah($s['subtotal']));
        $row('Potongan Voucher', '-' . rupiah($s['diskon']), 'CB', StrukPdf::GREEN);
    }
    $pdf->y += 2; $pdf->garis($pdf->y, false); $pdf->y += 6;
    $pdf->teks($M, $pdf->y + 11, 'Total Pembayaran', 9, 'B', StrukPdf::PINK);
    $pdf->teks($M, $pdf->y + 11, rupiah($s['total']), 11, 'CB', StrukPdf::PINK, 'R', $isi); $pdf->y += 18;
    $pdf->garis($pdf->y); $pdf->y += 6;
    $row('Metode Pembayaran', strtoupper(metode_lengkap($b)));
    $row('Status Pembayaran', 'LUNAS', 'CB', StrukPdf::GREEN);
    $pdf->y += 2; $pdf->garis($pdf->y); $pdf->y += 8;
    $pdf->teks($M, $pdf->y + 8, 'Terima kasih telah mempercayakan', 7.5, 'B', StrukPdf::INK, 'C', $isi); $pdf->y += 10;
    $pdf->teks($M, $pdf->y + 8, "cucian Anda kepada Regar's Laundry!", 7.5, 'B', StrukPdf::INK, 'C', $isi); $pdf->y += 12;
    $pdf->teks($M, $pdf->y + 8, 'Simpan struk ini sebagai bukti pembayaran yang sah.', 6.5, 'N', StrukPdf::MUTED, 'C', $isi); $pdf->y += 10;
    $pdf->unduh('Struk-' . $s['id_trx'] . '.pdf');
}

/** Modal preview struk + tombol cetak langsung & simpan PDF (dipakai admin dan pelanggan). */
function modal_struk(int $idPesanan, string $close, string $judul = 'PREVIEW CETAK STRUK'): string
{
    $s = struk_data($idPesanan);
    $h = '<div class="modal open"><div class="modal-box sm struk-modal">'
       . '<div class="modal-head" style="background:#F7F8FC"><b class="muted" style="letter-spacing:.06em;font-size:13px">' . e($judul) . '</b><a class="modal-x" href="' . e($close) . '">' . icon('x', 18) . '</a></div>';
    if (!$s) {
        return $h . '<div class="modal-body"><div class="m-note">' . icon('info', 15) . '<span>Struk hanya dapat dicetak setelah pembayaran dinyatakan <b>lunas</b>.</span></div></div>'
            . '<div class="modal-foot"><a class="btn btn-outline-pink" href="' . e($close) . '">Tutup</a></div></div></div>';
    }
    return $h . '<div class="modal-body" style="background:#F7F8FC">' . struk_html($s) . '</div>'
        . '<div class="modal-foot struk-actions"><a class="btn btn-outline-pink" href="' . e($close) . '">Tutup</a>'
        . '<a class="btn btn-light" href="' . e(url('struk.php?id=' . $idPesanan . '&format=pdf')) . '">' . icon('download', 16) . ' Simpan PDF</a>'
        . '<a class="btn btn-primary" target="_blank" rel="noopener" href="' . e(url('struk.php?id=' . $idPesanan . '&format=cetak')) . '">' . icon('printer', 16) . ' Cetak Struk</a></div></div></div>';
}
