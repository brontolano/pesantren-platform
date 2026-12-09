<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-18fc466e-b1a7-4377-81fd-317c2e989aef.png', 'gudang-kampus'],
  ['exec-356f6a91-11f8-4fab-8ae8-247714684875.png', 'halte'],
  ['exec-496e046c-4df2-4439-89ba-64f2469967f6.png', 'kebun-edukasi'],
  ['exec-2d8739c4-dc84-4929-93fa-c8374309e90b.png', 'klinik'],
  ['exec-a87f69db-dd93-496c-89df-a34c34603aa6.png', 'kolam-ikan'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/ruang-pesantren/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 10 icons.\n";
