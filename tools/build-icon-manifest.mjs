import { createHash } from 'node:crypto';
import { readdir, readFile, writeFile, stat } from 'node:fs/promises';
import { join, relative } from 'node:path';

const root = join(process.cwd(), 'public/assets/brand/icons/300/png/256');
const themes = (await readdir(root, { withFileTypes: true })).filter(x => x.isDirectory()).map(x => x.name).sort();
const icons = [];
for (const theme of themes) {
  const files = (await readdir(join(root, theme))).filter(x => x.endsWith('.png') && x !== 'contact-sheet.png').sort();
  for (const file of files) {
    const path = join(root, theme, file);
    const bytes = await readFile(path);
    icons.push({ theme, slug: file.slice(0, -4), path: relative(join(process.cwd(), 'public'), path).replaceAll('\\', '/'), bytes: bytes.length, sha256: createHash('sha256').update(bytes).digest('hex') });
  }
}
const manifest = { version: 1, format: 'png', size: 256, themes, count: icons.length, icons };
await writeFile(join(process.cwd(), 'public/assets/brand/icons/300/manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(`icon manifest generated: ${icons.length} PNGs`);
