# pesantren.online Brand Portal

Gunakan `docs/brand/BRAND-CONTEXT.md` sebagai acuan positioning, audiens, arsitektur produk, aturan penamaan, status klaim, dan status penerapan halaman publik. `BRAND_GUIDELINES.md` tetap menjadi acuan visual dan verbal lengkap di folder ini.

## Status saat ini

Brand production memakai `pesantren.online` sebagai nama resmi. Fokus utamanya pesantren, dengan cakupan terbuka untuk lembaga Islam dan sosial yang memiliki kebutuhan kerja serupa. Pesan utama menjual manfaat dan pendampingan, bukan daftar fitur.

Seluruh halaman publik production yang memakai header/footer bersama menggunakan token brand, Plus Jakarta Sans, dan Tabler Icons. Keputusan produk memensiunkan `/v3` dengan redirect permanen ke `/`; perubahan source menerapkannya setelah rilis.

This package is organized like a public brand portal: each brand element has an approved asset, a usage rule, and a clear handoff for designers and developers.

## Sections

1. **Logo** — primary lockup, mono, reverse, and icon-only assets.
2. **Clear space** — keep at least the height of the logo’s gold dot around the mark.
3. **Minimum size** — 160 px wide for the full lockup, 24 px for the icon.
4. **Color** — Emerald, Deep Teal, Knowledge Gold, Warm Ivory, and Ink Navy.
5. **Backgrounds** — use primary on light backgrounds and reverse on dark/photographic backgrounds.
6. **Misuse** — do not stretch, recolor, outline, rotate, crop, or place on noisy imagery.
7. **Icon** — use the icon-only mascot for favicon, app tile, avatar, and compact navigation.
8. **Thematic icon system** — use the 300-icon package and its reuse rules for product, tenant, and community surfaces.
9. **Module mascots** — use the registry-keyed SVG/PNG pair for module cards, navigation, and platform documentation.

## Download map

| File | Usage |
|---|---|
| `pesantren-online-logo-primary.png` | Default website and document lockup |
| `pesantren-online-logo-mono-black.png` | One-color print and light backgrounds |
| `pesantren-online-logo-reverse.png` | Dark backgrounds and hero overlays |
| `pesantren-online-icon.png` | Favicon, app icon, avatar, compact UI |
| `docs/brand/BRAND_GUIDELINES.md` | Full rules and brand system |
| `docs/brand/BRAND-ICON-SYSTEM.md` | Thematic icon rules and reuse contract |
| `brand-assets/ikon-tematik-pesantren-online-300/` | 300 production icons, previews, and UGC style reference |
| `public/assets/brand/mascot-<key>.png` | Live module mascots used across the website |
| `public/assets/brand/mascot-manifest.json` | Labels and paths for the `/brand` mascot gallery |

## Digital implementation

```html
<img src="/assets/pesantren-online-logo-primary.png"
     alt="pesantren.online"
     width="240" height="auto">
```

For dark hero backgrounds, use the reverse asset. Do not recreate the logo with live text unless the approved asset is unavailable.

## Review checklist

- Logo is an approved asset.
- Clear space is visible.
- Contrast is sufficient.
- Minimum size is respected.
- Background does not compete with the symbol.
- Icon and wordmark are not redrawn or rearranged.

## Asset halaman brand

Halaman /brand menampilkan logo utama, reverse, monokrom, favicon/icon, maskot modul resmi, serta tautan dokumentasi. Favicon memakai public/assets/brand/pesantren-online-icon.png pada ukuran 192 dan 512 px.
