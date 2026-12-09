<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-7de4dc3f-53c1-4228-9ed2-070ab7e4fb6a.png', 'gerbang-pesantren'],
  ['exec-8496e5ba-952b-4ce1-8782-b18d00edf810.png', 'perpustakaan'],
  ['exec-9d79489a-1246-415e-9002-fc284f25cc30.png', 'ruang-kelas'],
  ['exec-533e0a77-0250-4493-9a8d-f473ec0527a2.png', 'aula'],
  ['exec-e51bff58-014c-45ec-8682-b852c29b6099.png', 'kantin'],
];
$category = 'ruang-pesantren';
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    $path = "$base/public/assets/brand/icons/300/png/$size/$category/$name.png";
    imagepng($dst, $path, 6); imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 1 icons.\n";
