<?php
$root = __DIR__ . '/../public/assets/brand/icons/300';
$sourceRoot = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89';
$items = [
    'koridor' => 'exec-c82809cf-67b0-47fa-9e06-cff1060830be.png',
    'laboratorium-komputer' => 'exec-facd6865-f78b-4560-a85f-9943a6dcc19b.png',
    'laboratorium-sains' => 'exec-0ffc7311-7fae-4d2b-8144-a6fddf6caa47.png',
    'lapangan-basket' => 'exec-d8a952af-cc30-43c8-b014-3dc8bfe5faf8.png',
    'lapangan' => 'exec-99d1d664-86cf-49b0-94b3-ac358407e05c.png',
];
foreach ($items as $name => $file) {
    $source = imagecreatefrompng($sourceRoot . '/' . $file);
    if (!$source) throw new RuntimeException("Cannot read $file");
    foreach ([256, 24] as $size) {
        $target = imagecreatetruecolor($size, $size);
        imagealphablending($target, false); imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));
        imagepng($target, "$root/png/$size/ruang-pesantren/$name.png", 9); imagedestroy($target);
    }
    imagedestroy($source); echo "Installed $name\n";
}
