import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const required = [
  ['README-V2.md', ['apps/platform-v2', 'Laravel 13', 'basis data tenant', 'packages/pesantren-design-system', 'masih dalam tahap pengembangan']],
  ['docs/v2/product/scope.md', ['Ringkasan', 'Draf', 'nonaktif']],
  ['docs/v2/product/permissions-and-tenancy.md', ['PlatformOperator', 'Admin tenant', 'server']],
  ['docs/PRD-REDESIGN-PESANTREN-ONLINE.md', ['Fakta implementasi Laravel v2', 'editor profil publik tenant', 'builder halaman/artikel', 'tidak menjadi bukti kapabilitas v2']],
  ['docs/v2/product/roadmap.md', ['MFA operator', 'Portal Orang Tua', 'OPS-01', 'OPS-02', 'PIL-01', 'RPO', 'tata kelola kontribusi', 'sukarela', 'belum membuktikan bahwa layanan siap untuk pengguna publik']],
  ['resources/views/landing.blade.php', ['Siapkan layanan digital pesantren secara bertahap.', 'Setelah penyiapan selesai dan modul identitas aktif, pengelola dapat menayangkan profil publik serta halaman informasi sederhana.', 'PPDB, administrasi akademik, dan Portal Orang Tua belum tersedia di fondasi v2.', 'Konsultasikan kebutuhan']],
  ['docs/v2/design-system/guide.md', ['WCAG 2.2 AA', '24×24', 'Ponsel', 'Fokus', 'Blade/Livewire', 'kartu/baris bertumpuk', 'packages/pesantren-design-system']],
  ['docs/v2/operations/installation.md', ['Windows PowerShell', 'Linux/macOS shell', '.env.example', 'example.invalid', 'composer.lock', 'laravel/boost', 'IDE', 'laravel/ai']],
  ['docs/v2/operations/staging.md', ['MFA', 'LCP/INP/CLS', 'belum diketahui']],
  ['docs/v2/operations/backup-restore-rollback.md', ['Backup', 'Restore', 'Rollback']],
  ['docs/v2/testing/verification.md', ['tenant B', 'p95', 'postgres']],
];
for (const [relative, needles] of required) {
  const content = await readFile(path.join(root, relative), 'utf8');
  for (const needle of needles) assert.ok(content.toLowerCase().includes(needle.toLowerCase()), `${relative} must mention ${needle}`);
}

const workflow = await readFile(path.join(root, '.github/workflows/platform-v2.yml'), 'utf8');
for (const marker of ['name: Platform v2 quality', '  push:', '  pull_request:', "      - 'packages/pesantren-design-system/**'", 'permissions:\n  contents: read', 'postgres:16', 'DB_CONNECTION: central', "php-version: '8.3'", 'composer validate --no-check-publish', 'boost:install --no-interaction', 'vendor/bin/pint --test', 'php artisan test', 'npm ci --no-audit --no-fund', 'npm run build', 'actions/upload-artifact@v4']) {
  assert.ok(workflow.includes(marker), `workflow must include ${marker}`);
}
assert.ok(!/^\s*(?:workflow_dispatch|deployment|release):/m.test(workflow), 'workflow must run from branch/PR changes only');
assert.ok(!/^\s*uses:\s*[^\r\n]*(?:deploy|hosting)/im.test(workflow), 'quality workflow must not use deployment actions');
assert.ok(!/^\s*run:\s*(?:ssh|scp|rsync|.*migrate\s+--force.*https)/im.test(workflow), 'quality workflow must not run deployment commands');

console.log('v2 documentation verification passed');
