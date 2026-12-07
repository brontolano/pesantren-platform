import fs from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';

const root = process.cwd();
const php = path.resolve(root, '..', '.runtime', 'php-8.3.37', 'php.exe');
const views = [
  path.resolve(root, 'resources/views/public/blog/index.blade.php'),
  path.resolve(root, 'resources/views/public/blog/show.blade.php'),
  path.resolve(root, 'resources/views/partials/public-header.blade.php'),
  path.resolve(root, 'resources/views/partials/public-footer.blade.php'),
];

if (!fs.existsSync(php)) {
  console.error(`portable PHP not found: ${php}`);
  process.exit(1);
}

const code = `require ${JSON.stringify(path.resolve(root, 'vendor/autoload.php'))}; $compiler = new Illuminate\\View\\Compilers\\BladeCompiler(new Illuminate\\Filesystem\\Filesystem(), ${JSON.stringify(path.resolve(root, 'storage/framework/views'))}); foreach (${JSON.stringify(views)} as $view) { $compiler->compile($view); echo basename($view)." ok\\n"; }`;
const result = spawnSync(php, ['-r', code], { cwd: root, encoding: 'utf8' });
process.stdout.write(result.stdout ?? '');
process.stderr.write(result.stderr ?? '');
if (result.status !== 0) process.exit(result.status ?? 1);
console.log('central blog blade compilation passed');
