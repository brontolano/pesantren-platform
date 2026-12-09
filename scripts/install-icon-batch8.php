<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-86823ced-da4c-450b-93df-75a4dfe1cd48.png', 'masuk-platform'],
  ['exec-be8ed636-2748-45d5-ae18-6e9f10f98db8.png', 'prasyarat-modul'],
  ['exec-bd7f99c6-cfec-47ad-ae25-0ce6b5d925c9.png', 'peran-pengelola'],
  ['exec-8f0a9e68-a300-497e-8286-c4f9187fc54f.png', 'undangan-admin'],
  ['exec-a2fda8c0-6948-48db-a454-572ccb974f43.png', 'sinkronisasi'],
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
echo "Installed Batch 8 icons.\n";
