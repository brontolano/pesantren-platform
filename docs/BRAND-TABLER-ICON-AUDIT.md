# Audit peluang Tabler Icons

Audit ini memetakan titik yang layak diberi ikon Tabler. Ikon hanya ditambahkan bila memperjelas fungsi, status, atau urutan; bukan sebagai ornamen kosong.

## Prioritas implementasi

| Halaman | Area | Ikon yang disarankan | Alasan |
|---|---|---|---|
| `/` | Status hero “Siaga 24/7” | `ti ti-clock-check` | Memperjelas status kesiapsiagaan. |
| `/` | Tiga langkah mulai | `ti ti-map`, `ti ti-layout-grid`, `ti ti-trending-up` | Membantu pemindaian urutan 01–03. |
| `/jelajahi-platform` | Sembilan kartu ruang kerja | `ti ti-door`, `ti ti-users`, `ti ti-settings`, `ti ti-building-warehouse`, `ti ti-message`, `ti ti-file-description`, `ti ti-school`, `ti ti-wallet`, `ti ti-dashboard` | Membuat perbedaan ruang terbaca sebelum judul dibaca. |
| `/jelajahi-platform` | Tiga langkah proses | `ti ti-compass`, `ti ti-adjustments`, `ti ti-route` | Menguatkan alur “kenali → pilih → tumbuh”. |
| `/jelajahi-platform` | CTA “Mulai percakapan” | `ti ti-arrow-up-right` atau `ti ti-message-circle` | Menandai tindakan utama. |
| `/module/{slug}` | Eyebrow modul | ikon sesuai modul | Memberi anchor visual yang konsisten pada hero modul. |
| `/module/{slug}` | Navigasi lanjut/kembali | `ti ti-arrow-right`, `ti ti-arrow-left`, `ti ti-map-2` | Memperjelas navigasi linear dan kembali ke peta. |
| `/layanan` | Badge “Direncanakan” | `ti ti-clock` | Menyampaikan status tanpa menambah warna baru. |
| `/cara-kerja` | Enam langkah | `ti ti-book-open`, `ti ti-send`, `ti ti-search`, `ti ti-settings`, `ti ti-shield-check`, `ti ti-chart-dots` | Membantu scanning proses panjang. |
| `/status` | Notice placeholder | `ti ti-info-circle` | Membedakan informasi status dari body text. |
| `/kontak` | Email, WhatsApp, jam operasional | `ti ti-mail`, `ti ti-brand-whatsapp`, `ti ti-clock` | Mempercepat pemindaian kanal. |
| `/bantuan` | FAQ summary | `ti ti-chevron-down` | Affordance disclosure; gunakan CSS, bukan ikon dekoratif. |
| `/brand` | Contoh penggunaan | sudah memakai preview dan contoh Tabler | Tidak perlu menambah ikon lain. |

## Aturan implementasi

- Gunakan webfont `@tabler/icons-webfont` melalui class `ti ti-*`.
- Ikon dekoratif memakai `aria-hidden="true"`; kontrol yang hanya berisi ikon wajib punya accessible name.
- Ukuran default UI 1rem–1.25rem; hero highlight maksimal 1.5rem–2rem.
- Warna mengikuti token: `--emerald`, `--deep-teal`, atau `--gold`.
- Jangan memakai Tabler untuk logo Pesantren.Online atau mascot modul.
- Implementasikan prioritas P1 terlebih dahulu; lakukan visual QA pada desktop dan mobile sebelum memperluas ke halaman tenant.
