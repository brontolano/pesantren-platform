<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-5f7642e8-0d0e-4539-9f3a-3a9264417a2b.png', 'modul-diaktifkan'],
  ['exec-b2febc36-7588-445d-bf63-edb1bb1da8bb.png', 'modul-dijeda'],
  ['exec-0320ef90-8157-46f2-8ca4-293a28a48cbb.png', 'menu-navigasi'],
  ['exec-c69e4816-7d43-4d0e-b4bb-5262a37c70ce.png', 'verifikasi-domain'],
  ['exec-00cbf2fc-426a-4cf7-9f5e-fcc4313daeeb.png', 'unggah-media'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/platform-tenant/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 7 icons.\n";
