<?php

namespace App\Services;

class BarcodeService
{
    /**
     * Dapatkan URL QR Code beresolusi tinggi untuk disematkan dalam email E-Ticket.
     */
    public static function getQrCodeUrl(string $code, int $size = 260): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&margin=10&data=' . urlencode($code);
    }

    /**
     * URL PNG HTTPS untuk barcode Code 128 yang aman ditampilkan klien email.
     */
    public static function getCode128ImageUrl(string $code, int $height = 65): string
    {
        return 'https://bwipjs-api.metafloor.com/?bcid=code128&text='
            . rawurlencode($code)
            . '&includetext&scale=2&height=' . $height;
    }

    /**
     * Generate Barcode Code 128 sebagai vektor SVG murni (ringan, tajam, tanpa dependensi eksternal).
     */
    public static function getCode128Svg(string $code, int $height = 70, int $barWidth = 2): string
    {
        // Karakter start, data, checksum, stop untuk Code 128 Subset B
        $patterns = [
            ' ' => '212222', '!' => '222122', '"' => '222221', '#' => '121223', '$' => '121322',
            '%' => '131222', '&' => '122213', '\'' => '122312', '(' => '132212', ')' => '221213',
            '*' => '221312', '+' => '231212', ',' => '112232', '-' => '122132', '.' => '122231',
            '/' => '113222', '0' => '123122', '1' => '123221', '2' => '223211', '3' => '221132',
            '4' => '221231', '5' => '213212', '6' => '223112', '7' => '312131', '8' => '311222',
            '9' => '321122', ':' => '321221', ';' => '312212', '<' => '322112', '=' => '322211',
            '>' => '212123', '?' => '212321', '@' => '232121', 'A' => '111323', 'B' => '131123',
            'C' => '131321', 'D' => '112313', 'E' => '132113', 'F' => '132311', 'G' => '211313',
            'H' => '231113', 'I' => '231311', 'J' => '112133', 'K' => '112331', 'L' => '132131',
            'M' => '113123', 'N' => '113321', 'O' => '133121', 'P' => '313121', 'Q' => '211331',
            'R' => '231131', 'S' => '213113', 'T' => '213311', 'U' => '213131', 'V' => '311123',
            'W' => '311321', 'X' => '331121', 'Y' => '312113', 'Z' => '312311', '[' => '332111',
            '\\' => '314111', ']' => '221411', '^' => '431111', '_' => '111224', '`' => '111422',
            'a' => '121124', 'b' => '121421', 'c' => '141122', 'd' => '141221', 'e' => '112214',
            'f' => '112412', 'g' => '122114', 'h' => '122411', 'i' => '142112', 'j' => '142211',
            'k' => '241211', 'l' => '221114', 'm' => '413111', 'n' => '241112', 'o' => '134111',
            'p' => '111242', 'q' => '121142', 'r' => '121241', 's' => '114212', 't' => '124112',
            'u' => '124211', 'v' => '411212', 'w' => '421112', 'x' => '421211', 'y' => '212141',
            'z' => '214121', '{' => '412121', '|' => '111143', '}' => '111341', '~' => '131141',
            'START' => '211214', 'STOP' => '2331112'
        ];

        $code = strtoupper(trim($code));
        $len = strlen($code);
        $checksum = 104; // Start Code B value

        $sequence = $patterns['START'];

        for ($i = 0; $i < $len; $i++) {
            $char = $code[$i];
            $ascii = ord($char);
            $val = $ascii - 32;
            $checksum += ($val * ($i + 1));
            $sequence .= $patterns[$char] ?? $patterns[' '];
        }

        $checkVal = $checksum % 103;
        // Map checkVal back to pattern
        $checkAscii = $checkVal + 32;
        $checkChar = chr($checkAscii);
        $sequence .= $patterns[$checkChar] ?? $patterns[' '];
        $sequence .= $patterns['STOP'];

        // Gambar barcode SVG
        $x = 10;
        $rects = '';
        $seqLen = strlen($sequence);

        for ($i = 0; $i < $seqLen; $i++) {
            $width = (int)$sequence[$i] * $barWidth;
            if ($i % 2 === 0) {
                // Bar hitam
                $rects .= "<rect x=\"{$x}\" y=\"0\" width=\"{$width}\" height=\"{$height}\" fill=\"#0f172a\" />";
            }
            $x += $width;
        }

        $totalWidth = $x + 10;
        $totalHeight = $height + 24;

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$totalHeight}\" width=\"100%\" height=\"{$totalHeight}\" style=\"background:#ffffff;display:block;\">";
        $svg .= $rects;
        $svg .= "<text x=\"" . ($totalWidth / 2) . "\" y=\"" . ($height + 16) . "\" font-family=\"monospace\" font-size=\"12\" font-weight=\"bold\" fill=\"#334155\" text-anchor=\"middle\" letter-spacing=\"2\">{$code}</text>";
        $svg .= "</svg>";

        return $svg;
    }
}
