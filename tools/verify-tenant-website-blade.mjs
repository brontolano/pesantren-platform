import fs from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';

const root = process.cwd();
const php = path.resolve(root, '..', '.runtime', 'php-8.3.37', 'php.exe');
const view = path.resolve(root, 'resources/views/filament/pages/cms/website-builder.blade.php');

if (!fs.existsSync(php)) {
  console.error(`portable PHP not found: ${php}`);
  process.exit(1);
}

const code = `require ${JSON.stringify(path.resolve(root, 'vendor/autoload.php'))}; $source = file_get_contents(${JSON.stringify(view)}); $source = preg_replace('/<x-[^>]+\\/>/s', '', $source); $source = preg_replace('/<x-[^>]+>/s', '<div>', $source); $source = preg_replace('/<\\/x-[^>]+>/s', '</div>', $source); $compiler = new Illuminate\\View\\Compilers\\BladeCompiler(new Illuminate\\Filesystem\\Filesystem(), ${JSON.stringify(path.resolve(root, 'storage/framework/views'))}); $compiler->compileString($source); echo basename(${JSON.stringify(view)})." ok\\n";`;
const result = spawnSync(php, ['-r', code], { cwd: root, encoding: 'utf8' });
process.stdout.write(result.stdout ?? '');
process.stderr.write(result.stderr ?? '');
if (result.status !== 0) process.exit(result.status ?? 1);
console.log('tenant website Blade directives compilation passed (component tags elided)');
