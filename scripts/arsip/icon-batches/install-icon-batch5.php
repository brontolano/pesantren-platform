<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-2419d3fc-fa51-432d-a476-ec0b2224d0e5.png', 'pembayaran'],
  ['exec-bfd9bbb2-8c5a-417a-8638-154fd6e3d207.png', 'inventaris'],
  ['exec-588fed90-c462-48e5-b9b7-a0feac1e7d37.png', 'jadwal-piket'],
  ['exec-f9876fb1-46b1-4434-b334-4b4379927c6d.png', 'surat-resmi'],
  ['exec-788ed524-3733-4d45-bfa9-f1d04f9192df.png', 'pengaduan'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/operasional-layanan/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 5 icons.\n";
