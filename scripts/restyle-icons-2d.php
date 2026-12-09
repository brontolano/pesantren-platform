<?php

declare(strict_types=1);

$root = dirname(__DIR__) . '/public/assets/brand/icons/300/png';
$palette = [
    [6, 63, 63],      // deep outline
    [8, 122, 88],     // emerald
    [37, 150, 111],   // teal green
    [244, 212, 121],  // warm gold
    [217, 165, 46],   // gold accent
    [255, 249, 239],  // ivory
    [232, 243, 239],  // pale green
    [52, 82, 78],     // muted shadow
];

function nearest(array $palette, int $r, int $g, int $b): array
{
    $best = $palette[0];
    $distance = PHP_INT_MAX;
    foreach ($palette as $color) {
        $d = (($r - $color[0]) ** 2) + (($g - $color[1]) ** 2) + (($b - $color[2]) ** 2);
        if ($d < $distance) {
            $distance = $d;
            $best = $color;
        }
    }
    return $best;
}

foreach (['24', '256'] as $size) {
    $files = glob($root . '/' . $size . '/**/*.png', GLOB_BRACE) ?: [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $size));
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'png') continue;
        $path = $file->getPathname();
        $image = @imagecreatefrompng($path);
        if (!$image) continue;
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $w = imagesx($image); $h = imagesy($image);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $index = imagecolorat($image, $x, $y);
                $a = ($index >> 24) & 0x7F;
                if ($a >= 127) continue;
                $r = ($index >> 16) & 0xFF; $g = ($index >> 8) & 0xFF; $b = $index & 0xFF;
                [$nr, $ng, $nb] = nearest($palette, $r, $g, $b);
                imagesetpixel($image, $x, $y, imagecolorallocatealpha($image, $nr, $ng, $nb, $a));
            }
        }
        imagepng($image, $path, 6);
        imagedestroy($image);
    }
}

echo "Restyled PNG icons in 24 and 256 sizes.\n";
