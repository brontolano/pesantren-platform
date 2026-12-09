<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-f6911357-9237-4550-8a3a-436a644281ca.png', 'kamar-santri'],
  ['exec-1a3fd7e8-89f4-490f-ba77-efbdcfa4ab92.png', 'jadwal-ibadah'],
  ['exec-3e73c1a7-6c27-4462-8640-4e84b29a10a4.png', 'kotak-p3k'],
  ['exec-f90a7b02-2e53-4a98-966a-a2db69843cd0.png', 'izin-pulang'],
  ['exec-83d4d829-8939-40f2-a673-e372eb070b05.png', 'kegiatan-pagi'],
];
foreach ($items as [$source, $name]) {
  $src = imagecreatefrompng($generated . $source);
  foreach ([256, 24] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
    imagepng($dst, "$base/public/assets/brand/icons/300/png/$size/kehidupan-asrama/$name.png", 6);
    imagedestroy($dst);
  }
  imagedestroy($src);
}
echo "Installed Batch 3 icons.\n";
