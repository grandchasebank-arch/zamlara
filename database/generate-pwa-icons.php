<?php

if (! extension_loaded('gd')) {
    fwrite(STDERR, "GD extension required\n");
    exit(1);
}

$dir = __DIR__.'/../public/icons';
if (! is_dir($dir)) {
    mkdir($dir, 0755, true);
}

function makeIcon(string $path, int $size): void
{
    $img = imagecreatetruecolor($size, $size);
    $primary = imagecolorallocate($img, 14, 165, 233);
    $white = imagecolorallocate($img, 255, 255, 255);
    imagefilledrectangle($img, 0, 0, $size, $size, $primary);

    $margin = (int) round($size * 0.22);
    $thickness = max(2, (int) round($size * 0.07));

    for ($i = 0; $i < $thickness; $i++) {
        imageline($img, $margin, $margin + $i, $size - $margin, $margin + $i, $white);
        imageline($img, $margin, $size - $margin - $i, $size - $margin, $size - $margin - $i, $white);
        imageline($img, $margin + $i, $margin, $size - $margin - $i, $size - $margin, $white);
    }

    imagepng($img, $path);
    imagedestroy($img);
}

makeIcon($dir.'/favicon.png', 32);
makeIcon($dir.'/apple-touch-icon.png', 180);
makeIcon($dir.'/icon-192.png', 192);
makeIcon($dir.'/icon-512.png', 512);
makeIcon($dir.'/icon-maskable-512.png', 512);

echo "Generated PWA icons in {$dir}\n";
