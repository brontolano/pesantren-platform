import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const topology = await readFile(path.join(root, 'docs/v2/operations/deployment-topology.md'), 'utf8');
const deploy = await readFile(path.join(root, 'docs/DEPLOY-VPS.md'), 'utf8');
const cutover = await readFile(path.join(root, 'docs/v2/operations/production-cutover.md'), 'utf8');

assert.match(topology, /pesantren-platform/);
assert.match(deploy, /single|hanya|target produksi/i);
assert.match(cutover, /ARSIP \/ TIDAK OPERASIONAL/);
assert.doesNotMatch(deploy, /docker-compose v2|pesantren-v2-live.*(?:buat|jalankan|deploy)/i);
assert.doesNotMatch(topology, /172\.30\.0\.4:8080/);

console.log('deployment topology checks passed');
