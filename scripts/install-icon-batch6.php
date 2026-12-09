<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$generated = 'C:/Users/User/.codex/generated_images/01a25aa7-1a56-7220-b0a6-cb9ed5509f89/';
$items = [
  ['exec-1712d6c0-1830-41ca-88fc-f8e2ddef9605.png', 'profil-tenant'],
  ['exec-00cc5030-2e9c-43cf-b027-3643e1af588b.png', 'pengaturan-brand'],
  ['exec-c6f76e6c-fcb6-4c59-a7d5-7746f385d954.png', 'pratinjau-situs'],
  ['exec-0f2b369f-a159-468c-bad4-9d5c0a5e70ec.png', 'terbitkan-halaman'],
  ['exec-39fdc706-bdf2-4b9c-8762-434363db6bbe.png', 'status-domain'],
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
echo "Installed Batch 6 icons.\n";
