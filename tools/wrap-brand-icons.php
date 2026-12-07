<?php

declare(strict_types=1);

$root = __DIR__ . '/../public/assets/brand/icons/300/svg';
$files = glob($root . '/*/*.svg') ?: [];

foreach ($files as $file) {
    $source = file_get_contents($file);
    if ($source === false || str_contains($source, 'data-brand-frame="pesantren-online"')) {
        continue;
    }

    preg_match('/<title>(.*?)<\/title>/s', $source, $titleMatch);
    $title = htmlspecialchars(trim($titleMatch[1] ?? basename($file, '.svg')), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    preg_match('/<svg[^>]*>(.*)<\/svg>/s', $source, $bodyMatch);
    $body = trim($bodyMatch[1] ?? '');
    $body = preg_replace('/<title>.*?<\/title>/s', '', $body) ?? $body;
    $body = preg_replace('/\s*\/?>\s*$/', '', $body) ?? $body;

    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 144 144" role="img" aria-labelledby="title" data-brand-frame="pesantren-online">
  <title id="title">{$title}</title>
  <path fill="#E8F3EF" stroke="#063F3F" stroke-width="4" stroke-linejoin="round" d="M72 9c-31 0-52 16-52 42v32c0 20 13 34 30 39h44c17-5 30-19 30-39V51C124 25 103 9 72 9Z"/>
  <path fill="#F4D479" stroke="#063F3F" stroke-width="4" stroke-linejoin="round" d="M72 16c-24 0-40 12-40 34v17c10-8 18-11 27-11h26c9 0 17 3 27 11V50c0-22-16-34-40-34Z"/>
  <g transform="translate(36 30) scale(3)" fill="none" stroke="#063F3F" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">
    {$body}
  </g>
  <path fill="#FFF9EF" stroke="#063F3F" stroke-width="4" stroke-linejoin="round" d="M21 88c17-8 34-8 51 1 17-9 34-9 51-1l-10 24c-14-7-28-7-41 0-13-7-27-7-41 0z"/>
  <path fill="none" stroke="#087A58" stroke-width="4" stroke-linecap="round" d="M34 101c13-5 25-5 38 2 13-7 25-7 38-2"/>
  <path fill="#D9A52E" stroke="#063F3F" stroke-width="3" d="M72 92l5 5 7 1-5 5 1 7-8-3-8 3 1-7-5-5 7-1z"/>
  <circle fill="#D9A52E" stroke="#063F3F" stroke-width="3" cx="51" cy="111" r="6"/>
  <circle fill="#D9A52E" stroke="#063F3F" stroke-width="3" cx="93" cy="111" r="6"/>
</svg>
SVG;
    file_put_contents($file, $svg);
}

echo 'Wrapped ' . count($files) . " brand icons.\n";
