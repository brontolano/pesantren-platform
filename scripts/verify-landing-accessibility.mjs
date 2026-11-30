import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const landing = await readFile('resources/views/landing.blade.php', 'utf8');

function rule(selector) {
    const escaped = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const matches = [...landing.matchAll(new RegExp(`(?:^|\\n)\\s*${escaped}\\s*\\{([^}]*)\\}`, 'g'))];

    assert.ok(matches.length > 0, `CSS rule exists for ${selector}`);

    return matches.at(-1)[1];
}

function property(block, name) {
    const match = block.match(new RegExp(`(?:^|;)\\s*${name}\\s*:\\s*([^;]+)`));

    assert.ok(match, `CSS property ${name} exists`);

    return match[1].trim();
}

function px(value) {
    const match = value.match(/([\d.]+)px/);

    assert.ok(match, `Expected pixel value, received ${value}`);

    return Number(match[1]);
}

function colorChannels(color) {
    const hex = color.trim().match(/^#([\da-f]{3}|[\da-f]{6})$/i)?.[1];

    assert.ok(hex, `Expected a hex color, received ${color}`);

    const expanded = hex.length === 3 ? [...hex].map((digit) => `${digit}${digit}`).join('') : hex;

    return expanded.match(/[\da-f]{2}/gi).map((channel) => Number.parseInt(channel, 16) / 255);
}

function luminance(color) {
    const [red, green, blue] = colorChannels(color).map((channel) => (
        channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4
    ));

    return (0.2126 * red) + (0.7152 * green) + (0.0722 * blue);
}

function contrastRatio(foreground, background) {
    const first = luminance(foreground);
    const second = luminance(background);

    return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}

assert.match(landing, /<html\s+lang="id">/i, 'document declares Indonesian as its language');
assert.match(landing, /class="skip-link"\s+href="#main"/, 'page offers a skip link');
assert.match(landing, /<main\s+id="main"/, 'skip link resolves to the main landmark');

const focusLine = landing.split(/\r?\n/).find((line) => line.includes('a:focus-visible,'));
const focusRule = focusLine?.slice(focusLine.indexOf('{') + 1, focusLine.lastIndexOf('}')) ?? '';
for (const control of ['a', 'summary', 'button', 'input', 'select', 'textarea']) {
    assert.ok(focusLine?.includes(`${control}:focus-visible`), `${control} has an explicit visible keyboard-focus rule`);
}
assert.match(focusRule, /outline:\s*3px\s+solid\s+var\(--po-jade\)/, 'keyboard focus uses a visible jade outline');

const rootVariables = Object.fromEntries(
    [...landing.matchAll(/--po-([\w-]+):\s*(#[\da-f]{3,6})\s*;/gi)].map(([, name, value]) => [name, value]),
);
const stepNumber = rule('.flow-number');
const stepForeground = property(stepNumber, 'color').match(/var\(--po-([\w-]+)\)/)?.[1];
const stepBackground = property(stepNumber, 'background').match(/var\(--po-([\w-]+)\)/)?.[1];

assert.ok(stepForeground && rootVariables[stepForeground], 'step number foreground resolves to a color token');
assert.ok(stepBackground && rootVariables[stepBackground], 'step number background resolves to a color token');
const stepContrast = contrastRatio(rootVariables[stepForeground], rootVariables[stepBackground]);
assert.ok(stepContrast >= 4.5, `step-number text contrast is at least 4.5:1 (measured ${stepContrast.toFixed(2)}:1)`);

for (const selector of ['.button', '.nav-actions .button', '.hero-actions .button']) {
    const controlRule = rule(selector);
    const minHeightValue = controlRule.match(/(?:^|;)\s*min-height\s*:\s*([^;]+)/)?.[1]?.trim();
    assert.ok(minHeightValue, `${selector} defines a minimum touch-target height`);
    const minHeight = px(minHeightValue);
    assert.ok(minHeight >= 24, `${selector} is at least 24 CSS px high (measured ${minHeight}px)`);
}

const body = property(rule('body'), 'font');
const lineHeight = Number(body.match(/\/(\d+(?:\.\d+)?)/)?.[1]);
const baseFontSize = px(body.match(/\s(\d+(?:\.\d+)?px)\//)?.[1] ?? '');
const mobileSummary = rule('.mobile-menu summary');
const mobileFontSize = px(property(mobileSummary, 'font-size'));
const mobilePadding = property(mobileSummary, 'padding').match(/([\d.]+)px\s+[\d.]+px/);
assert.ok(Number.isFinite(lineHeight) && mobilePadding, 'mobile disclosure typography and padding are measurable');
const summaryTargetHeight = (mobileFontSize * lineHeight) + (2 * Number(mobilePadding[1]));
assert.ok(summaryTargetHeight >= 24, `mobile menu disclosure is at least 24 CSS px high (measured ${summaryTargetHeight.toFixed(1)}px)`);

console.log(`OK (landing accessibility baseline: visible focus, ${stepContrast.toFixed(2)}:1 step-number contrast, and interactive targets >= 24 CSS px; body ${baseFontSize}px)`);
