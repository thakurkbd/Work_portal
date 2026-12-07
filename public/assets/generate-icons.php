<?php
/**
 * Generate PWA Icons (One-time use)
 * Uses PHP GD library
 */

$sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$outputDir = __DIR__ . '/icons';

if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

foreach ($sizes as $size) {
    $img = imagecreatetruecolor($size, $size);

    // Gradient background
    for ($y = 0; $y < $size; $y++) {
        $ratio = $y / $size;
        $r = (int)(27 + (37 - 27) * $ratio);   // #1B365D → #2563EB
        $g = (int)(54 + (99 - 54) * $ratio);
        $b = (int)(93 + (235 - 93) * $ratio);
        $color = imagecolorallocate($img, $r, $g, $b);
        imagefilledrectangle($img, 0, $y, $size, $y + 1, $color);
    }

    // White rounded square in center
    $white = imagecolorallocate($img, 255, 255, 255);
    $padding = (int)($size * 0.28);
    $boxSize = $size - ($padding * 2);
    imagefilledrectangle($img, $padding, $padding, $padding + $boxSize, $padding + $boxSize, $white);

    // "W" letter
    $text = 'W';
    $fontSize = (int)($size * 0.32);
    $textColor = imagecolorallocate($img, 27, 54, 93);
    $fontWidth = imagefontwidth(5) * strlen($text);
    $x = ($size - $fontWidth) / 2 + 5;
    $y = ($size - imagefontheight(5)) / 2;
    imagestring($img, 5, (int)$x, (int)$y, $text, $textColor);

    imagepng($img, "$outputDir/icon-$size.png");
    imagedestroy($img);
}

echo "✅ Icons generated in: $outputDir";
echo "<br><br>Delete this file after use!";