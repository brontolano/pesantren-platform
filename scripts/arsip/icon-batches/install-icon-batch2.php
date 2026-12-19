<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-93b55fa4-8c13-4a7d-bd85-7ecb3c279084.png', 'mushaf'],
  ['exec-e7887ed4-a50b-47c7-8674-f7e134d9611a.png', 'kitab-kuning'],
  ['exec-eda65e61-7851-4141-b426-81fa33e7c4c4.png', 'progres-hafalan'],
  ['exec-8b15556c-22c7-44ad-803a-1135cb9af5fa.png', 'presensi'],
  ['exec-16dc1bdd-1e7a-4fe8-932a-9905893ab124.png', 'rapor'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/akademik-tahfiz/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 2 icons.\n";
