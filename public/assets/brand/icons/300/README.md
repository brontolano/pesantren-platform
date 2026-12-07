# Pesantren.Online icon assets

This folder is the web-ready, reusable PNG package of 300 Pesantren.Online theme icons.

## Structure

- `png/256/<theme>/<slug>.png` contains the official transparent PNG used by the brand page and product UI.
- `manifest.json` contains the stable theme/slug paths, byte sizes, and SHA-256 checksums for reuse verification.
- `svg/<theme>/<slug>.svg` is retained only as an internal legacy source and is not the display format.
- `katalog.csv` maps the display name, theme, subtheme, source package, SVG path, and PNG path.

Themes use stable folder slugs:

- `ruang-pesantren`
- `akademik-tahfiz`
- `kehidupan-asrama`
- `operasional-layanan`
- `platform-tenant`
- `komunitas-komunikasi`

The source package and previews remain in `brand-assets/ikon-tematik-pesantren-online-300/`. Keep the folder slugs and file names stable when reusing icons in the website, platform, or application. Verify an asset against `manifest.json` before copying it into another product.
