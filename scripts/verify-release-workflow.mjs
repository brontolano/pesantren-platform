import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const workflow = await readFile(path.join(root, '.github/workflows/platform-v2.yml'), 'utf8');
const [pushTrigger, pullRequestTrigger] = workflow.split(/^  pull_request:\s*$/m, 2);
const releaseVerifierPath = "      - 'scripts/verify-release-workflow.mjs'";

for (const marker of [
  'composer audit --locked',
  'npm audit --omit=dev --audit-level=high',
  'docker/build-push-action@v6',
  'push: false',
  "'docs/PRD-REDESIGN-PESANTREN-ONLINE.md'",
]) {
  assert.ok(workflow.includes(marker), `Release workflow must include ${marker}`);
}

assert.ok(
  workflow.indexOf('composer audit --locked') < workflow.indexOf('Build release container (no push)'),
  'PHP dependency audit must run before the release container build',
);
assert.ok(
  workflow.indexOf('npm audit --omit=dev --audit-level=high') < workflow.indexOf('Build release container (no push)'),
  'Production JavaScript audit must run before the release container build',
);
assert.equal(
  pushTrigger.split(releaseVerifierPath).length - 1,
  1,
  'Push trigger must include the release workflow verifier exactly once',
);
assert.ok(
  pullRequestTrigger?.includes(releaseVerifierPath),
  'Pull request trigger must include the release workflow verifier',
);

assert.ok(!/^\s*workflow_dispatch:/m.test(workflow), 'Quality workflow cannot become a release trigger');
assert.ok(!/^\s*(?:ssh|rsync|scp|deploy):/mi.test(workflow), 'Quality workflow cannot deploy or access a server');

console.log('release workflow checks passed');
