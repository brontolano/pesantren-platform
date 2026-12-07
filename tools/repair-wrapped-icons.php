<?php
declare(strict_types=1);
$files = glob(__DIR__ . '/../public/assets/brand/icons/300/svg/*/*.svg') ?: [];
foreach ($files as $file) {
    $svg = file_get_contents($file);
    if ($svg === false) continue;
    $svg = preg_replace_callback('/(<g[^>]*>\s*)(.*?)(\s*<\/g>)/s', static function (array $m): string {
        $body = trim($m[2]);
        if ($body !== '' && !str_ends_with($body, '>')) $body .= '/>';
        return $m[1] . "\n    " . $body . $m[3];
    }, $svg) ?? $svg;
    file_put_contents($file, $svg);
}
echo 'Repaired ' . count($files) . " wrapped icons.\n";
