<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-de3eda52-881f-40dc-a92a-8bb2978b3e8d.png', 'pengumuman'],
  ['exec-5c123b23-142f-4447-87f3-2b517ddf07e7.png', 'forum-diskusi'],
  ['exec-711e0e9a-c7a0-47bf-ac2d-9d83b8f5d631.png', 'pesan-masuk'],
  ['exec-84a69f14-9016-4f2b-a60c-8f366dd31466.png', 'grup-komunitas'],
  ['exec-01a5b214-76eb-4b77-8980-ede860576e9f.png', 'notifikasi'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/komunitas-komunikasi/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 4 icons.\n";
