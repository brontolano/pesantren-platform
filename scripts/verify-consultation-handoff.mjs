import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const view = await readFile(path.join(root, 'resources/views/landing.blade.php'), 'utf8');
const source = await readFile(path.join(root, 'public/js/consultation-handoff.js'), 'utf8');

assert.match(view, /role="form" aria-labelledby="consultation-title"/);
assert.match(view, /id="consultation-organization"[^>]*required/);
assert.match(view, /id="consultation-topic"[^>]*required/);
assert.match(view, /Isi formulir ini tidak disimpan di situs/);
assert.match(view, /Pesan baru terkirim setelah Anda menekan tombol Kirim di WhatsApp/);
assert.match(view, /<script src="\/js\/consultation-handoff\.js" defer><\/script>/);
assert.doesNotMatch(source, /\bfetch\s*\(|XMLHttpRequest|localStorage|sessionStorage/);

function makeElement(value = '') {
  return {
    value,
    valid: true,
    disabled: false,
    hidden: true,
    href: '',
    textContent: '',
    handlers: {},
    addEventListener(type, handler) { this.handlers[type] = handler; },
    reportValidity() { return this.valid; },
    focus() { this.focused = true; },
  };
}

function runHandoff({ popupBlocked = false } = {}) {
  const elements = new Map([
    ['consultation-organization', makeElement('Pondok Contoh')],
    ['consultation-topic', makeElement('Profil dan situs lembaga')],
    ['consultation-details', makeElement('Perlu meninjau situs lembaga.')],
    ['consultation-submit', makeElement()],
    ['consultation-status', makeElement()],
    ['consultation-fallback', makeElement()],
  ]);
  const opened = [];
  const document = { getElementById: (id) => elements.get(id) ?? null };
  const window = {
    open(url, target) {
      opened.push({ url, target });
      return popupBlocked ? null : { opener: window };
    },
  };

  vm.runInNewContext(source, { document, window });
  return { elements, opened };
}

const normal = runHandoff();
const organization = normal.elements.get('consultation-organization');
const submit = normal.elements.get('consultation-submit');

organization.valid = false;
submit.handlers.click();
assert.equal(organization.focused, true, 'required field must receive focus');
assert.equal(normal.opened.length, 0, 'invalid form must not open WhatsApp');

organization.valid = true;
submit.handlers.click();
assert.equal(normal.opened.length, 1, 'a valid handoff opens one WhatsApp tab');
assert.equal(normal.opened[0].target, '_blank');
assert.equal(submit.disabled, true, 'submit is disabled after handoff begins');
assert.equal(normal.elements.get('consultation-fallback').hidden, false);
assert.match(normal.elements.get('consultation-status').textContent, /tekan Kirim/);

const target = new URL(normal.opened[0].url);
assert.equal(target.hostname, 'wa.me');
assert.match(target.searchParams.get('text'), /Nama lembaga: Pondok Contoh/);
assert.match(target.searchParams.get('text'), /Kebutuhan: Profil dan situs lembaga/);
assert.match(target.searchParams.get('text'), /Perlu meninjau situs lembaga/);
submit.handlers.click();
assert.equal(normal.opened.length, 1, 'second activation must not open a duplicate tab');

const blocked = runHandoff({ popupBlocked: true });
blocked.elements.get('consultation-submit').handlers.click();
assert.equal(blocked.opened.length, 1);
assert.equal(blocked.elements.get('consultation-fallback').hidden, false, 'fallback link stays available when pop-ups are blocked');

console.log('OK (WhatsApp handoff, browser-only input, truthful send status, duplicate click guard, popup fallback)');
