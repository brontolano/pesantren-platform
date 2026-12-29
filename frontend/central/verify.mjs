import assert from "node:assert/strict";
import { existsSync, readFileSync } from "node:fs";

// Laravel injects only these trusted Blade fragments into the public export.
const home = readFileSync("out/index.html", "utf8");
const platform = readFileSync("out/platform/index.html", "utf8");
for (const route of ["tentang", "kontak", "keamanan-privasi", "jelajahi-platform"]) {
  assert.ok(existsSync("out/" + route + "/index.html"), "Missing central route " + route);
}
for (const marker of ['<div id="central-news"></div>', '<div id="central-assistant"></div>', 'Kerja rapi.', '/daftar', '/platform/login']) {
  assert.ok(home.includes(marker), "Missing public export marker " + marker);
}
assert.ok(platform.includes("Memuat data pusat"), "Missing protected dashboard");
assert.ok(!platform.includes("Nadia S."), "Example records leaked into the dashboard");
for (const html of [home, platform]) {
  assert.ok(html.includes("</head>"));
  const assets = Array.from(html.matchAll(/(?:src|href)="(\/_next\/static\/[^"]+)"/g), m => m[1]);
  assert.ok(assets.some(path => path.endsWith(".css")) && assets.some(path => path.endsWith(".js")));
  for (const path of assets) assert.ok(existsSync("out" + path), "Missing asset " + path);
}
console.log("Verified the public page, dashboard shell, and Next assets.");
