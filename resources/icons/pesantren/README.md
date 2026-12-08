# Pesantren.Online custom icons

Ikon UI native untuk website pesantren.online, mengikuti `docs/brand/BRAND_GUIDELINES.md`.

## Prinsip

- Viewbox 24 × 24; stroke default 1.8 px, rounded cap/join.
- Gunakan `currentColor` agar ikon mengikuti konteks warna komponen.
- Primary: `#087A58`; dark/reverse: `#064C4A` atau `#FFF9EF`; accent terbatas: `#D9A52E`.
- Jangan memakai warna sebagai satu-satunya penanda status atau makna.

## Penggunaan

```html
<svg aria-hidden="true" width="24" height="24">
  <use href="/assets/icons/pesantren/icon-sprite.svg#dashboard"></use>
</svg>
```

Ikon yang tersedia: `dashboard`, `building`, `book`, `people`, `finance`, `message`, `shield`, `network`.
