<?php
/** Grafik garis/area SVG sederhana (tanpa library). $data = [['label'=>..., 'value'=>...], ...] */
function svg_line_chart(array $data, int $w = 640, int $h = 240): string
{
    $padL = 56; $padR = 16; $padT = 16; $padB = 34;
    $max = max(1, ...array_map(fn($d) => (float)$d['value'], $data));
    $step = 10 ** max(0, floor(log10($max)));
    $max = ceil($max / $step) * $step;
    $n = count($data);
    $cw = $w - $padL - $padR; $ch = $h - $padT - $padB;
    $pts = [];
    foreach ($data as $i => $d) {
        $x = $padL + ($n > 1 ? $i * $cw / ($n - 1) : $cw / 2);
        $y = $padT + $ch - ((float)$d['value'] / $max) * $ch;
        $pts[] = [$x, $y, $d];
    }
    $line = implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $pts));
    $area = "$padL," . ($padT + $ch) . " $line " . ($padL + $cw) . ',' . ($padT + $ch);
    $s = '<svg class="chart-svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Grafik pendapatan"><defs><linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#DB2777" stop-opacity=".35"/><stop offset="1" stop-color="#DB2777" stop-opacity="0"/></linearGradient></defs>';
    for ($g = 0; $g <= 4; $g++) {
        $y = $padT + $ch - $g * $ch / 4;
        $v = $max * $g / 4;
        $lbl = $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',') . 'jt' : ($v >= 1000 ? round($v / 1000) . 'k' : (string)round($v));
        $s .= '<line x1="' . $padL . '" x2="' . ($w - $padR) . '" y1="' . $y . '" y2="' . $y . '" stroke="#ECEDF5"/><text x="' . ($padL - 8) . '" y="' . ($y + 4) . '" font-size="10" text-anchor="end" fill="#9A9EB5">' . $lbl . '</text>';
    }
    $s .= '<polygon points="' . $area . '" fill="url(#gArea)"/><polyline points="' . $line . '" fill="none" stroke="#DB2777" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
    foreach ($pts as $i => [$x, $y, $d]) {
        $last = $i === $n - 1;
        $s .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="4.5" fill="#fff" stroke="#DB2777" stroke-width="2"><title>' . e($d['label']) . ': ' . e(rupiah($d['value'])) . '</title></circle>';
        $s .= '<text x="' . round($x, 1) . '" y="' . ($h - 10) . '" font-size="10.5" text-anchor="middle" fill="' . ($last ? '#DB2777' : '#7A7F9A') . '" font-weight="' . ($last ? 700 : 500) . '">' . e($d['label']) . '</text>';
    }
    return $s . '</svg>';
}
