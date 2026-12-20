<?php
/**
 * Pembuat PDF sederhana tanpa library tambahan (PHP murni).
 * Dipakai owner untuk mengunduh Data Pemesanan, Data Transaksi, dan Laporan Usaha.
 * Halaman A4 lanskap, huruf Helvetica bawaan PDF.
 */
class LaporanPdf
{
    private float $W = 841.89, $H = 595.28;                 // A4 lanskap (pt); tegak bila $tegak = true
    private const M = 34;
    private array $pages = [];
    private string $buf = '';
    private float $y = 0;
    private string $judul, $sub;
    private ?array $tblHead = null;
    private ?string $logo = null; private int $logoW = 0, $logoH = 0;

    private const PINK = [219, 39, 119], NAVY = [30, 58, 138], INK = [17, 24, 39], MUTED = [107, 114, 128],
        LINE = [243, 215, 228], PINK50 = [253, 242, 248], ZEBRA = [250, 250, 253];

    public static array $wN = [], $wB = [];

    public function __construct(string $judul, string $sub = '', bool $tegak = false)
    {
        $this->judul = $judul; $this->sub = $sub;
        if ($tegak) { $this->W = 595.28; $this->H = 841.89; }
        if (!self::$wN) self::initWidths();
        $this->muatLogo();
        $this->halamanBaru();
    }

    /* ---------- Lebar huruf Helvetica (per 1000 unit) ---------- */
    public static function initWidths(): void
    {
        $n = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
        $b = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];
        foreach ($n as $i => $w) { self::$wN[$i + 32] = $w; self::$wB[$i + 32] = $b[$i]; }
    }
    public static function enc(string $s): string
    {
        $s = strtr($s, ['–' => '-', '—' => '-', '·' => '-', '•' => '-', '’' => "'", '“' => '"', '”' => '"', '…' => '...', '×' => 'x', '−' => '-', '≤' => '<=']);
        $out = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
        return $out === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $out;
    }
    public function lebar(string $s, float $size, bool $bold = false): float
    {
        $t = self::enc($s); $w = 0; $tbl = $bold ? self::$wB : self::$wN;
        for ($i = 0, $n = strlen($t); $i < $n; $i++) $w += $tbl[ord($t[$i])] ?? 556;
        return $w * $size / 1000;
    }
    private function potong(string $s, float $max, float $size, bool $bold): string
    {
        if ($this->lebar($s, $size, $bold) <= $max) return $s;
        while (mb_strlen($s) > 1 && $this->lebar($s . '...', $size, $bold) > $max) $s = mb_substr($s, 0, -1);
        return rtrim($s) . '...';
    }

    /* ---------- Primitif gambar ---------- */
    private function rgb(array $c, bool $fill = true): string
    {
        return sprintf('%.3f %.3f %.3f %s ', $c[0] / 255, $c[1] / 255, $c[2] / 255, $fill ? 'rg' : 'RG');
    }
    public function rect(float $x, float $y, float $w, float $h, array $fill, ?array $stroke = null): void
    {
        $this->buf .= 'q ' . $this->rgb($fill) . ($stroke ? $this->rgb($stroke, false) . '0.6 w ' : '')
            . sprintf('%.2f %.2f %.2f %.2f re %s Q' . "\n", $x, $this->H - $y - $h, $w, $h, $stroke ? 'B' : 'f');
    }
    public function garis(float $x1, float $y1, float $x2, array $c, float $tebal = 0.6): void
    {
        $this->buf .= 'q ' . $this->rgb($c, false) . sprintf('%.2f w %.2f %.2f m %.2f %.2f l S Q', $tebal, $x1, $this->H - $y1, $x2, $this->H - $y1) . "\n";
    }
    /** $y = garis dasar teks dari atas halaman; $align L/C/R terhadap kotak lebar $w. */
    public function teks(float $x, float $y, string $s, float $size = 9, bool $bold = false, array $c = self::INK, string $align = 'L', float $w = 0): void
    {
        if ($align !== 'L' && $w > 0) {
            $tw = $this->lebar($s, $size, $bold);
            $x += $align === 'R' ? $w - $tw : ($w - $tw) / 2;
        }
        $t = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], self::enc($s));
        $this->buf .= 'BT ' . $this->rgb($c) . sprintf('/%s %.1f Tf %.2f %.2f Td (%s) Tj ET', $bold ? 'F2' : 'F1', $size, $x, $this->H - $y, $t) . "\n";
    }

    /* ---------- Halaman ---------- */
    private function muatLogo(): void
    {
        $f = APP_ROOT . '/assets/img/logo.png';
        if (!is_file($f) || !function_exists('imagecreatefrompng') || !function_exists('imagejpeg')) return;
        $src = @imagecreatefrompng($f); if (!$src) return;
        $w = imagesx($src); $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
        ob_start(); imagejpeg($dst, null, 90); $this->logo = ob_get_clean();
        $this->logoW = $w; $this->logoH = $h;
    }
    private function halamanBaru(): void
    {
        if ($this->buf !== '') $this->pages[] = $this->buf;
        $this->buf = '';
        $first = !$this->pages;
        // Pita atas
        $this->rect(0, 0, $this->W, 6, self::PINK);
        $x = self::M;
        if ($this->logo) {
            $h = 30; $w = $h * $this->logoW / max(1, $this->logoH);
            $this->buf .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q\n", $w, $h, $x, $this->H - 20 - $h);
            $x += $w + 10;
        }
        $this->teks($x, 34, "Regar's Laundry", 15, true, self::PINK);
        $this->teks($x, 47, $GLOBALS['APP']['alamat'] . ', ' . $GLOBALS['APP']['kota'] . '  -  Telp/WA ' . $GLOBALS['APP']['telepon'], 8, false, self::MUTED);
        $this->teks($this->W - self::M - $this->lebarJudul(), 32, $this->judul, $first ? 14 : 11, true, self::NAVY, 'R', $this->lebarJudul());
        if ($this->sub !== '') $this->teks($this->W - self::M - $this->lebarJudul(), 46, $this->sub, 8.5, false, self::MUTED, 'R', $this->lebarJudul());
        $this->garis(self::M, 58, $this->W - self::M, self::LINE, 1);
        $this->y = 74;
        if ($this->tblHead) $this->kepalaTabel();
    }
    private function sisa(): float { return $this->H - 40 - $this->y; }
    private function pastikan(float $h): void { if ($this->sisa() < $h) $this->halamanBaru(); }

    /* ---------- Komponen ---------- */
    private function lebarJudul(): float { return $this->W > $this->H ? 300 : 190; }
    /** Pecah teks menjadi beberapa baris agar muat selebar $max. */
    public function bungkus(string $s, float $max, float $size, bool $bold = false): array
    {
        $out = [];
        foreach (preg_split('/\R/', $s) as $par) {
            $baris = '';
            foreach (preg_split('/\s+/', trim($par)) as $kata) {
                $coba = $baris === '' ? $kata : "$baris $kata";
                if ($baris !== '' && $this->lebar($coba, $size, $bold) > $max) { $out[] = $baris; $baris = $kata; }
                else $baris = $coba;
            }
            $out[] = $baris;
        }
        return $out;
    }
    /** Dua kolom label : nilai berdampingan. $kolom = [[[label, nilai], ...], [[label, nilai], ...]] */
    public function infoKolom(array $kolom): void
    {
        $gap = 18; $n = count($kolom); $w = ($this->W - 2 * self::M - $gap * ($n - 1)) / $n; $lw = 82;
        $tinggi = [];
        foreach ($kolom as $ci => $items) {
            $h = 0; foreach ($items as [, $v]) $h += 13 * count($this->bungkus((string)$v, $w - $lw - 8, 8.5, true)) + 3;
            $tinggi[$ci] = $h;
        }
        $H = max($tinggi) + 16; $this->pastikan($H + 8);
        foreach ($kolom as $ci => $items) {
            $x = self::M + $ci * ($w + $gap); $yy = $this->y + 8;
            $this->rect($x, $this->y, $w, $H, self::ZEBRA, self::LINE);
            foreach ($items as [$l, $v]) {
                $this->teks($x + 10, $yy + 10, $l, 8, false, self::MUTED);
                foreach ($this->bungkus((string)$v, $w - $lw - 8, 8.5, true) as $k => $baris)
                    $this->teks($x + $lw, $yy + 10 + $k * 13, $baris, 8.5, true, self::INK);
                $yy += 13 * count($this->bungkus((string)$v, $w - $lw - 8, 8.5, true)) + 3;
            }
        }
        $this->y += $H + 14;
    }
    /** Kotak catatan berwarna dengan teks terbungkus. */
    public function catatan(string $s, bool $tegas = false): void
    {
        $lebar = $this->W - 2 * self::M; $lines = $this->bungkus($s, $lebar - 24, 8.5, $tegas);
        $h = 12 * count($lines) + 14; $this->pastikan($h + 8);
        $this->rect(self::M, $this->y, $lebar, $h, self::PINK50, self::LINE);
        foreach ($lines as $i => $l) $this->teks(self::M + 12, $this->y + 17 + $i * 12, $l, 8.5, $tegas, $tegas ? self::NAVY : self::INK);
        $this->y += $h + 12;
    }
    /** Deretan kotak ringkasan: [[label, nilai], ...] */
    public function ringkasan(array $items): void
    {
        $n = count($items); if (!$n) return;
        $gap = 10; $w = ($this->W - 2 * self::M - $gap * ($n - 1)) / $n; $h = 44;
        $this->pastikan($h + 10);
        foreach ($items as $i => [$lbl, $val]) {
            $x = self::M + $i * ($w + $gap);
            $this->rect($x, $this->y, $w, $h, self::PINK50, self::LINE);
            $this->teks($x + 10, $this->y + 16, strtoupper($lbl), 7, true, self::MUTED);
            $this->teks($x + 10, $this->y + 34, $this->potong((string)$val, $w - 20, 13, true), 13, true, self::NAVY);
        }
        $this->y += $h + 16;
    }
    public function subjudul(string $s): void
    {
        $this->pastikan(40);
        $this->teks(self::M, $this->y + 10, $s, 10.5, true, self::NAVY);
        $this->y += 18;
    }
    /**
     * Tabel. $kolom = [[judul, lebarRelatif, 'L'|'C'|'R'], ...]
     * $baris = list of list string; $total = baris penutup (opsional).
     */
    public function tabel(array $kolom, array $baris, ?array $total = null, string $kosong = 'Tidak ada data.'): void
    {
        $sum = array_sum(array_column($kolom, 1)); $lebarTotal = $this->W - 2 * self::M;
        foreach ($kolom as &$k) $k[1] = $k[1] / $sum * $lebarTotal;
        unset($k);
        $this->tblHead = $kolom;
        $this->pastikan(60);
        $this->kepalaTabel();
        if (!$baris) {
            $this->teks(self::M, $this->y + 16, $kosong, 9, false, self::MUTED, 'C', $lebarTotal);
            $this->y += 26;
        }
        foreach ($baris as $i => $r) {
            $this->pastikan(20);
            if ($i % 2) $this->rect(self::M, $this->y, $lebarTotal, 20, self::ZEBRA);
            $this->barisSel($r, false);
            $this->garis(self::M, $this->y, self::M + $lebarTotal, self::LINE, 0.5);
        }
        if ($total) {
            $this->pastikan(22);
            $this->rect(self::M, $this->y, $lebarTotal, 22, self::PINK50);
            $this->barisSel($total, true, 22);
        }
        $this->tblHead = null;
        $this->y += 14;
    }
    private function kepalaTabel(): void
    {
        $lebarTotal = $this->W - 2 * self::M;
        $this->rect(self::M, $this->y, $lebarTotal, 22, self::NAVY);
        $x = self::M;
        foreach ($this->tblHead as [$j, $w, $a]) {
            $this->teks($x + 6, $this->y + 14.5, $this->potong(strtoupper($j), $w - 12, 7.5, true), 7.5, true, [255, 255, 255], $a, $w - 12);
            $x += $w;
        }
        $this->y += 22;
    }
    private function barisSel(array $r, bool $bold, float $h = 20): void
    {
        $x = self::M;
        foreach ($this->tblHead as $i => [, $w, $a]) {
            $v = (string)($r[$i] ?? '');
            $warna = $bold ? self::NAVY : self::INK;
            $this->teks($x + 6, $this->y + $h / 2 + 3, $this->potong($v, $w - 12, 8.5, $bold), 8.5, $bold, $warna, $a, $w - 12);
            $x += $w;
        }
        $this->y += $h;
    }

    /* ---------- Keluaran ---------- */
    public function unduh(string $namaFile): never
    {
        $this->pages[] = $this->buf; $this->buf = '';
        $total = count($this->pages);
        $dicetak = 'Dicetak ' . date('d/m/Y H:i') . ' WIB';
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $next = 5; $imgRef = '';
        if ($this->logo) {
            $objs[5] = "<< /Type /XObject /Subtype /Image /Width {$this->logoW} /Height {$this->logoH} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($this->logo) . " >>\nstream\n" . $this->logo . "\nendstream";
            $imgRef = ' /XObject << /Im1 5 0 R >>'; $next = 6;
        }
        $kids = [];
        foreach ($this->pages as $i => $content) {
            // Kaki halaman
            $this->buf = '';
            $this->garis(self::M, $this->H - 28, $this->W - self::M, self::LINE, 0.8);
            $this->teks(self::M, $this->H - 16, "Regar's Laundry  -  " . $this->judul, 7.5, false, self::MUTED);
            $this->teks($this->W / 2 - 100, $this->H - 16, $dicetak, 7.5, false, self::MUTED, 'C', 200);
            $this->teks($this->W - self::M - 150, $this->H - 16, 'Halaman ' . ($i + 1) . ' dari ' . $total, 7.5, true, self::MUTED, 'R', 150);
            $content .= $this->buf;
            $pid = $next++; $cid = $next++;
            $objs[$cid] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
            $objs[$pid] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>%s >> /Contents %d 0 R >>', $this->W, $this->H, $imgRef, $cid);
            $kids[] = "$pid 0 R";
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
        foreach ($objs as $id => $o) { $off[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$o\nendobj\n"; }
        $xref = strlen($pdf); $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $pdf .= isset($off[$i]) ? sprintf("%010d 00000 n \n", $off[$i]) : "0000000000 65535 f \n";
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info << /Title (" . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::enc($this->judul)) . ") /Producer (Regar's Laundry) >> >>\nstartxref\n$xref\n%%EOF";

        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0');
        echo $pdf;
        exit;
    }
}

/**
 * Struk pembayaran format thermal 80 mm (lebar 226,77 pt, tinggi menyesuaikan isi).
 * Huruf: Courier (angka/nilai, seperti struk kasir) dan Helvetica (label).
 */
class StrukPdf
{
    public const W = 226.77, M = 14;
    private array $ops = [];
    public float $y = 16;
    private ?string $logo = null; private int $logoW = 0, $logoH = 0;
    public const PINK = [219, 39, 119], INK = [17, 24, 39], MUTED = [100, 106, 120], LINE = [200, 205, 215], GREEN = [6, 118, 71];

    public function __construct() { if (!LaporanPdf::$wN) LaporanPdf::initWidths(); }

    public function lebar(string $s, float $size, string $font): float
    {
        $t = LaporanPdf::enc($s);
        if ($font === 'C' || $font === 'CB') return strlen($t) * 600 * $size / 1000;
        $tbl = $font === 'B' ? LaporanPdf::$wB : LaporanPdf::$wN; $w = 0;
        for ($i = 0, $n = strlen($t); $i < $n; $i++) $w += $tbl[ord($t[$i])] ?? 556;
        return $w * $size / 1000;
    }
    /** Pecah teks panjang menjadi beberapa baris sesuai lebar. */
    public function bungkus(string $s, float $max, float $size, string $font): array
    {
        $kata = preg_split('/\s+/', trim($s)); $baris = []; $cur = '';
        foreach ($kata as $k) {
            $coba = $cur === '' ? $k : "$cur $k";
            if ($this->lebar($coba, $size, $font) <= $max || $cur === '') $cur = $coba;
            else { $baris[] = $cur; $cur = $k; }
        }
        if ($cur !== '') $baris[] = $cur;
        return $baris ?: [''];
    }
    public function teks(float $x, float $y, string $s, float $size, string $font = 'N', array $c = self::INK, string $align = 'L', float $w = 0): void
    {
        if ($align !== 'L' && $w > 0) { $tw = $this->lebar($s, $size, $font); $x += $align === 'R' ? $w - $tw : ($w - $tw) / 2; }
        $this->ops[] = ['t', $x, $y, $s, $size, $font, $c];
    }
    public function garis(float $y, bool $putus = true): void { $this->ops[] = ['l', self::M, $y, self::W - self::M, $putus]; }
    public function kotak(float $x, float $y, float $w, float $h, array $fill): void { $this->ops[] = ['r', $x, $y, $w, $h, $fill]; }
    public function logo(float $h): void
    {
        $f = APP_ROOT . '/assets/img/logo.png';
        if (!is_file($f) || !function_exists('imagecreatefrompng')) return;
        $src = @imagecreatefrompng($f); if (!$src) return;
        $w0 = imagesx($src); $h0 = imagesy($src);
        $dst = imagecreatetruecolor($w0, $h0); imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopy($dst, $src, 0, 0, 0, 0, $w0, $h0);
        ob_start(); imagejpeg($dst, null, 90); $this->logo = ob_get_clean(); $this->logoW = $w0; $this->logoH = $h0;
        $w = $h * $w0 / max(1, $h0);
        $this->ops[] = ['i', (self::W - $w) / 2, $this->y, $w, $h];
        $this->y += $h + 6;
    }

    public function unduh(string $namaFile): never
    {
        $H = $this->y + 18;
        $esc = fn($t) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], LaporanPdf::enc($t));
        $rgb = fn($c, $op) => sprintf('%.3f %.3f %.3f %s ', $c[0] / 255, $c[1] / 255, $c[2] / 255, $op);
        $fonts = ['N' => 'F1', 'B' => 'F2', 'C' => 'F3', 'CB' => 'F4'];
        $c = '';
        foreach ($this->ops as $o) {
            switch ($o[0]) {
                case 't': $c .= 'BT ' . $rgb($o[6], 'rg') . sprintf('/%s %.1f Tf %.2f %.2f Td (%s) Tj ET', $fonts[$o[5]], $o[4], $o[1], $H - $o[2], $esc($o[3])) . "\n"; break;
                case 'l': $c .= 'q ' . $rgb(self::LINE, 'RG') . '0.6 w ' . ($o[4] ? '[2 2] 0 d ' : '') . sprintf('%.2f %.2f m %.2f %.2f l S Q', $o[1], $H - $o[2], $o[3], $H - $o[2]) . "\n"; break;
                case 'r': $c .= 'q ' . $rgb($o[5], 'rg') . sprintf('%.2f %.2f %.2f %.2f re f Q', $o[1], $H - $o[2] - $o[4], $o[3], $o[4]) . "\n"; break;
                case 'i': $c .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q\n", $o[3], $o[4], $o[1], $H - $o[2] - $o[4]); break;
            }
        }
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $base = [3 => 'Helvetica', 4 => 'Helvetica-Bold', 5 => 'Courier', 6 => 'Courier-Bold'];
        foreach ($base as $i => $f) $objs[$i] = "<< /Type /Font /Subtype /Type1 /BaseFont /$f /Encoding /WinAnsiEncoding >>";
        $img = '';
        if ($this->logo) {
            $objs[7] = "<< /Type /XObject /Subtype /Image /Width {$this->logoW} /Height {$this->logoH} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($this->logo) . " >>\nstream\n" . $this->logo . "\nendstream";
            $img = ' /XObject << /Im1 7 0 R >>';
        }
        $objs[8] = '<< /Length ' . strlen($c) . " >>\nstream\n$c\nendstream";
        $objs[9] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >>%s >> /Contents 8 0 R >>', self::W, $H, $img);
        $objs[2] = '<< /Type /Pages /Kids [9 0 R] /Count 1 >>';
        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
        foreach ($objs as $id => $o) { $off[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$o\nendobj\n"; }
        $xref = strlen($pdf); $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $pdf .= isset($off[$i]) ? sprintf("%010d 00000 n \n", $off[$i]) : "0000000000 65535 f \n";
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf; exit;
    }
}
