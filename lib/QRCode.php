<?php
/**
 * Simple QR Code Generator
 * Generates QR codes as SVG
 */

class QRCode
{
    public static function svg($text, $size = 200)
    {
        // Use Google Charts API for QR generation
        $encoded = urlencode($text);
        $url = "https://chart.googleapis.com/chart?cht=qr&chs={$size}x{$size}&chl={$encoded}";

        // Return SVG wrapper with embedded image
        return "<svg width='{$size}' height='{$size}' xmlns='http://www.w3.org/2000/svg'>
                    <image href='{$url}' width='{$size}' height='{$size}'/>
                </svg>";
    }

    public static function png($text, $size = 200)
    {
        $encoded = urlencode($text);
        return "https://chart.googleapis.com/chart?cht=qr&chs={$size}x{$size}&chl={$encoded}";
    }
}
?>