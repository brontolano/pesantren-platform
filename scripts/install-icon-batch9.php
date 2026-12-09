<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-c48c6ec1-2fa6-4315-8628-0bb6b412db0e.png', 'akses-kursi-roda'],
  ['exec-a612e8d5-cbcd-44f2-8807-ecea7f61b25f.png', 'area-wudu'],
  ['exec-00eabe98-9d6f-40ac-abdd-87bb5d29cab7.png', 'bengkel-praktik'],
  ['exec-35ed0bd2-c731-4bab-9e64-40c748e1353c.png', 'dapur-umum'],
  ['exec-b3eeacff-8d32-4845-b88a-86ac9f8bafb8.png', 'gazebo'],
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
echo "Installed Batch 9 icons.\n";
