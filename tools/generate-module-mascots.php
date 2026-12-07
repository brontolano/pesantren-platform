<?php

declare(strict_types=1);

$modules = [
    ['core', 'Inti Sistem', 'layers'],
    ['kesantrian', 'Kesantrian', 'people'],
    ['keuangan', 'Keuangan', 'coins'],
    ['notifikasi', 'Notifikasi WA', 'message'],
    ['cms', 'Website & CMS', 'browser'],
    ['ppdb', 'PPDB', 'clipboard'],
    ['portal_wali', 'Portal Wali', 'family'],
    ['ledger', 'Buku Besar (Akuntansi)', 'book'],
    ['pajak', 'Pajak', 'receipt'],
    ['payroll', 'Payroll', 'salary'],
    ['pembiayaan', 'Pembiayaan', 'hand-coin'],
    ['pengadaan', 'Pengadaan', 'cart'],
    ['akademik', 'Akademik', 'graduation'],
    ['asrama', 'Asrama', 'bunk'],
    ['tahfidz', 'Tahfidz', 'quran'],
    ['kesehatan', 'Kesehatan & Konseling', 'health'],
    ['kegiatan', 'Kegiatan & Perizinan', 'calendar'],
    ['mutu', 'Mutu / SYAMIL', 'badge'],
    ['crm', 'CRM & Penawaran', 'handshake'],
    ['koperasi', 'Koperasi / POS', 'store'],
    ['file_storage', 'File Storage', 'folder'],
    ['ai', 'AI Khadim Digital', 'robot'],
];

$marks = [
    'layers' => '<path d="m48 42 24-12 24 12-24 12z"/><path d="m48 54 24 12 24-12"/><path d="m48 66 24 12 24-12"/>',
    'people' => '<circle cx="72" cy="42" r="9"/><circle cx="52" cy="49" r="6"/><circle cx="92" cy="49" r="6"/><path d="M57 72c0-11 30-11 30 0M43 71c0-7 11-9 17-5M84 66c6-4 17-2 17 5"/>',
    'coins' => '<ellipse cx="61" cy="52" rx="16" ry="7"/><path d="M45 52v12c0 4 32 4 32 0V52"/><ellipse cx="83" cy="60" rx="16" ry="7"/><path d="M67 60v12c0 4 32 4 32 0V60"/>',
    'message' => '<path d="M47 40h42v27H62L51 75V67h-4z"/><path d="M58 49h20M58 58h12"/>',
    'browser' => '<rect x="43" y="37" width="58" height="39" rx="4"/><path d="M43 48h58M52 42h1M59 42h1M66 42h1M55 58h13M55 66h25"/>',
    'clipboard' => '<rect x="52" y="39" width="40" height="38" rx="3"/><path d="M62 39v-5h20v5M59 52l4 4 9-9M59 67l4 4 9-9"/>',
    'family' => '<circle cx="61" cy="47" r="7"/><circle cx="83" cy="47" r="7"/><circle cx="72" cy="61" r="6"/><path d="M50 75c0-9 22-9 22 0M72 75c0-9 22-9 22 0M65 77c0-8 14-8 14 0"/>',
    'book' => '<path d="M45 38c10-4 19-2 27 4v35c-8-6-17-8-27-4zM99 38c-10-4-19-2-27 4v35c8-6 17-8 27-4z"/><path d="M52 50h12M52 59h12M92 50H80M92 59H80"/>',
    'receipt' => '<path d="M49 36h46v43l-8-5-8 5-8-5-8 5-6-5z"/><path d="M59 49h26M59 59h19M59 69h12"/>',
    'salary' => '<circle cx="72" cy="47" r="12"/><path d="M55 76c0-13 34-13 34 0M72 35v24M64 47h16"/>',
    'hand-coin' => '<path d="M46 62h18l8 8h15a5 5 0 0 0 0-10H76l-6-6H56z"/><circle cx="88" cy="45" r="12"/><path d="M88 39v12M84 45h8"/>',
    'cart' => '<path d="M46 43h9l7 26h29l8-20H59"/><circle cx="67" cy="77" r="4"/><circle cx="88" cy="77" r="4"/><path d="M66 51h29M69 59h23"/>',
    'graduation' => '<path d="m42 48 30-15 30 15-30 15z"/><path d="M55 55v12c9 9 25 9 34 0V55M102 48v19"/>',
    'bunk' => '<path d="M48 38v39M96 38v39M48 52h48M48 72h48M56 45h18v7H56zM56 65h18v7H56z"/>',
    'quran' => '<path d="M47 40h50M47 40v34l25-10 25 10V40M52 49h14M52 57h14M92 49H78M92 57H78"/>',
    'health' => '<path d="M72 76c-25-15-27-28-18-34 6-4 13 0 18 7 5-7 12-11 18-7 9 6 7 19-18 34z"/><path d="M72 48v14M65 55h14"/>',
    'calendar' => '<rect x="47" y="38" width="50" height="38" rx="3"/><path d="M47 50h50M58 33v10M86 33v10M60 60h1M71 60h1M82 60h1M60 68h1M71 68h1"/>',
    'badge' => '<path d="m72 35 6 7 9-1 1 9 8 5-5 8 1 9-9-1-6 7-6-7-9 1 1-9-5-8 8-5 1-9 9 1z"/><path d="m65 55 6 6 10-12"/>',
    'handshake' => '<path d="m45 53 11-11 13 7 7-7 15 11-8 8-10-5-9 7zM55 65l-6 6M64 69l-5 5M74 69l-5 5M84 65l-5 5"/>',
    'store' => '<path d="M47 50h50v27H47zM43 50l5-14h48l5 14M55 50v-6M65 50v-6M79 50v-6M89 50v-6M59 77V62h26v15"/>',
    'folder' => '<path d="M43 45h22l6 7h30v27H43z"/><path d="M43 52h58"/>',
    'robot' => '<rect x="52" y="42" width="40" height="31" rx="9"/><path d="M72 42V34M68 34h8M61 55h1M82 55h1M63 65c5 4 13 4 18 0"/><circle cx="72" cy="29" r="3"/>',
];

$output = __DIR__ . '/../public/assets/brand/icons/modules';
if (! is_dir($output) && ! mkdir($output, 0775, true) && ! is_dir($output)) {
    throw new RuntimeException('Cannot create icon output directory.');
}

$manifest = [];
foreach ($modules as [$key, $label, $mark]) {
    $safeLabel = htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 144 144" role="img" aria-labelledby="title-{$key}">
  <title id="title-{$key}">{$safeLabel}</title>
  <path fill="#E8F3EF" stroke="#064C4A" stroke-width="4" stroke-linejoin="round" d="M72 9c-31 0-52 16-52 42v32c0 20 13 34 30 39h44c17-5 30-19 30-39V51C124 25 103 9 72 9Z"/>
  <path fill="#F3D98B" stroke="#064C4A" stroke-width="4" stroke-linejoin="round" d="M72 16c-24 0-40 12-40 34v16c8-8 16-11 24-11h32c8 0 16 3 24 11V50c0-22-16-34-40-34Z"/>
  <g fill="none" stroke="#064C4A" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">{$marks[$mark]}</g>
  <path fill="#FFF9EF" stroke="#064C4A" stroke-width="4" stroke-linejoin="round" d="M21 88c17-8 34-8 51 1 17-9 34-9 51-1l-10 24c-14-7-28-7-41 0-13-7-27-7-41 0z"/>
  <path fill="none" stroke="#087A58" stroke-width="4" stroke-linecap="round" d="M34 101c13-5 25-5 38 2 13-7 25-7 38-2"/>
  <path fill="#D9A52E" stroke="#064C4A" stroke-width="3" d="M72 92l5 5 7 1-5 5 1 7-8-3-8 3 1-7-5-5 7-1z"/>
  <circle fill="#D9A52E" stroke="#064C4A" stroke-width="3" cx="51" cy="111" r="6"/>
  <circle fill="#D9A52E" stroke="#064C4A" stroke-width="3" cx="93" cy="111" r="6"/>
</svg>
SVG;
    file_put_contents($output . '/' . $key . '.svg', $svg);
    $manifest[] = ['key' => $key, 'label' => $label, 'svg' => 'assets/brand/icons/modules/' . $key . '.svg', 'mark' => $mark];
}
file_put_contents($output . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
