# Stage 0: Composer deps (vendor/) untuk runtime Laravel.
FROM composer:latest AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction --ignore-platform-reqs

# Compatibility stage for the still-legacy public/tenant Laravel assets. The
# central/admin UI is built in the Next.js stage below.
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources/ resources/
COPY app/ app/
COPY --from=vendor /app/vendor vendor
RUN npm run build && node -e "const manifest = require('./public/build/manifest.json'); for (const path of ['resources/css/public-home.css', 'resources/js/central-chat.js', 'resources/css/template-reference.css']) if (!manifest[path]) throw Error('Missing Vite entry ' + path)"

# Next.js generates the central pages. Only its browser assets belong under public/.
FROM node:22-alpine AS central
ENV NEXT_TELEMETRY_DISABLED=1
WORKDIR /app/frontend/central
COPY frontend/central/package.json frontend/central/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/central/ ./
COPY resources/css/template-reference.css /app/resources/css/template-reference.css
RUN npm run build

# Stage 2: PHP application with FrankenPHP
FROM dunglas/frankenphp:latest-php8.3

# Install PHP extensions. Redis 6.4 enables phpser by default, but the PHP
# 8.3 build in the current FrankenPHP image does not ship php_phpser_api.h.
# Keep the serializer-free Redis 6.3 line until the image/toolchain supports it.
RUN install-php-extensions \
    pdo_pgsql \
    pgsql \
    zip \
    intl \
    bcmath \
    pcntl \
    redis-6.3.0 \
    gd \
    opcache

# postgresql-client 16 (cocok dgn server pg16) untuk backup/restore DB tenant dari panel.
# Default Debian bookworm = pg15 → mismatch; pakai repo PGDG untuk v16.
RUN apt-get update \
    && apt-get install -y --no-install-recommends gnupg lsb-release wget ca-certificates gzip clamav ffmpeg \
    && install -d /usr/share/postgresql-common/pgdg \
    && wget --quiet -O /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] http://apt.postgresql.org/pub/repos/apt $(lsb_release -cs)-pgdg main" > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-16 \
    && rm -rf /var/lib/apt/lists/*

# OPcache config for production (no revalidation)
RUN echo "opcache.enable=1\n\
opcache.memory_consumption=256\n\
opcache.max_accelerated_files=20000\n\
opcache.validate_timestamps=0\n\
opcache.interned_strings_buffer=16" > /usr/local/etc/php/conf.d/opcache-prod.ini

# Batas transport upload mengikuti maksimum video Blog Pusat 1 GB. Validasi
# per MIME/jenis file tetap dilakukan oleh CentralMediaLibrary (20/50/100/1024
# MB), sehingga menaikkan batas transport tidak melonggarkan kebijakan produk.
RUN echo "upload_max_filesize=1024M\n\
post_max_size=1024M\n\
memory_limit=256M\n\
max_file_uploads=30" > /usr/local/etc/php/conf.d/uploads-prod.ini

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .
COPY --from=frontend /app/public/build public/build
COPY --from=central /app/frontend/central/out/_next/static public/_next/static
COPY --from=central /app/frontend/central/out/index.html frontend/central/out/index.html
COPY --from=central /app/frontend/central/out/platform/index.html frontend/central/out/platform/index.html
COPY --from=central /app/frontend/central/out/platform-login/index.html frontend/central/out/platform-login/index.html
COPY --from=central /app/frontend/central/out/platform/tenants/index.html frontend/central/out/platform/tenants/index.html
COPY --from=central /app/frontend/central/out/platform/tenant-detail/index.html frontend/central/out/platform/tenant-detail/index.html
COPY --from=central /app/frontend/central/out/platform/tenant-editor/index.html frontend/central/out/platform/tenant-editor/index.html
COPY --from=central /app/frontend/central/out/platform/tenant-installation/index.html frontend/central/out/platform/tenant-installation/index.html
COPY --from=central /app/frontend/central/out/platform/server/index.html frontend/central/out/platform/server/index.html
COPY --from=central /app/frontend/central/out/platform/module-catalog/index.html frontend/central/out/platform/module-catalog/index.html
COPY --from=central /app/frontend/central/out/platform/leads/index.html frontend/central/out/platform/leads/index.html
COPY --from=central /app/frontend/central/out/platform/lead-detail/index.html frontend/central/out/platform/lead-detail/index.html
COPY --from=central /app/frontend/central/out/platform/incidents/index.html frontend/central/out/platform/incidents/index.html
COPY --from=central /app/frontend/central/out/platform/audit/index.html frontend/central/out/platform/audit/index.html
COPY --from=central /app/frontend/central/out/platform/domain-website/index.html frontend/central/out/platform/domain-website/index.html
COPY --from=central /app/frontend/central/out/platform/support-desk/index.html frontend/central/out/platform/support-desk/index.html
COPY --from=central /app/frontend/central/out/platform/visits/index.html frontend/central/out/platform/visits/index.html
COPY --from=central /app/frontend/central/out/platform/ai-platform/index.html frontend/central/out/platform/ai-platform/index.html
COPY --from=central /app/frontend/central/out/platform/platform-ai-provider-configs/index.html frontend/central/out/platform/platform-ai-provider-configs/index.html
COPY --from=central /app/frontend/central/out/platform/platform-ai-provider-config-editor/index.html frontend/central/out/platform/platform-ai-provider-config-editor/index.html
COPY --from=central /app/frontend/central/out/platform/notifications/index.html frontend/central/out/platform/notifications/index.html
COPY --from=central /app/frontend/central/out/platform/notification-editor/index.html frontend/central/out/platform/notification-editor/index.html
COPY --from=central /app/frontend/central/out/platform/module-activation/index.html frontend/central/out/platform/module-activation/index.html
COPY --from=central /app/frontend/central/out/platform/sessions/index.html frontend/central/out/platform/sessions/index.html
COPY --from=central /app/frontend/central/out/platform/users/index.html frontend/central/out/platform/users/index.html
COPY --from=central /app/frontend/central/out/platform/access-editor/index.html frontend/central/out/platform/access-editor/index.html
COPY --from=central /app/frontend/central/out/platform/roles/index.html frontend/central/out/platform/roles/index.html
COPY --from=central /app/frontend/central/out/platform/menu-settings/index.html frontend/central/out/platform/menu-settings/index.html
COPY --from=central /app/frontend/central/out/platform/chat/index.html frontend/central/out/platform/chat/index.html
COPY --from=central /app/frontend/central/out/platform/knowledge/index.html frontend/central/out/platform/knowledge/index.html
COPY --from=central /app/frontend/central/out/platform/media/index.html frontend/central/out/platform/media/index.html
COPY --from=central /app/frontend/central/out/platform/blog/index.html frontend/central/out/platform/blog/index.html
COPY --from=central /app/frontend/central/out/platform/blog-editor/index.html frontend/central/out/platform/blog-editor/index.html
COPY --from=central /app/frontend/central/out/platform/chat-statistics/index.html frontend/central/out/platform/chat-statistics/index.html
COPY --from=central /app/frontend/central/out/platform/media-settings/index.html frontend/central/out/platform/media-settings/index.html
COPY --from=central /app/frontend/central/out/platform/media-attempts/index.html frontend/central/out/platform/media-attempts/index.html
COPY --from=central /app/frontend/central/out/platform/support-access-view/index.html frontend/central/out/platform/support-access-view/index.html
COPY --from=central /app/frontend/central/out/tentang/index.html frontend/central/out/tentang/index.html
COPY --from=central /app/frontend/central/out/kontak/index.html frontend/central/out/kontak/index.html
COPY --from=central /app/frontend/central/out/keamanan-privasi/index.html frontend/central/out/keamanan-privasi/index.html
COPY --from=central /app/frontend/central/out/jelajahi-platform/index.html frontend/central/out/jelajahi-platform/index.html
COPY --from=central /app/frontend/central/out/daftar/index.html frontend/central/out/daftar/index.html
COPY --from=central /app/frontend/central/out/aktivasi/index.html frontend/central/out/aktivasi/index.html
COPY --from=central /app/frontend/central/out/chat/index.html frontend/central/out/chat/index.html
COPY --from=central /app/frontend/central/out/blog/index.html frontend/central/out/blog/index.html
COPY --from=central /app/frontend/central/out/santri-info/index.html frontend/central/out/santri-info/index.html
COPY --from=central /app/frontend/central/out/notifikasi/index.html frontend/central/out/notifikasi/index.html
COPY --from=central /app/frontend/central/out/akademik-alumni/index.html frontend/central/out/akademik-alumni/index.html
COPY --from=central /app/frontend/central/out/akademik-kelas/index.html frontend/central/out/akademik-kelas/index.html
COPY --from=central /app/frontend/central/out/akademik-kelas-detail/index.html frontend/central/out/akademik-kelas-detail/index.html
COPY --from=central /app/frontend/central/out/akademik-presensi/index.html frontend/central/out/akademik-presensi/index.html
COPY --from=central /app/frontend/central/out/kedisiplinan-jenis-tazir/index.html frontend/central/out/kedisiplinan-jenis-tazir/index.html
COPY --from=central /app/frontend/central/out/kegiatan/index.html frontend/central/out/kegiatan/index.html
COPY --from=central /app/frontend/central/out/pimpinan/index.html frontend/central/out/pimpinan/index.html
COPY --from=central /app/frontend/central/out/perizinan/index.html frontend/central/out/perizinan/index.html
COPY --from=central /app/frontend/central/out/keamanan/index.html frontend/central/out/keamanan/index.html
COPY --from=central /app/frontend/central/out/keamanan-gerbang/index.html frontend/central/out/keamanan-gerbang/index.html
COPY --from=central /app/frontend/central/out/keamanan-tamu/index.html frontend/central/out/keamanan-tamu/index.html
COPY --from=central /app/frontend/central/out/keamanan-log/index.html frontend/central/out/keamanan-log/index.html
COPY --from=central /app/frontend/central/out/humas/index.html frontend/central/out/humas/index.html
COPY --from=central /app/frontend/central/out/humas-berita/index.html frontend/central/out/humas-berita/index.html
COPY --from=central /app/frontend/central/out/humas-detail/index.html frontend/central/out/humas-detail/index.html
COPY --from=central /app/frontend/central/out/humas-galeri/index.html frontend/central/out/humas-galeri/index.html
COPY --from=central /app/frontend/central/out/tu/index.html frontend/central/out/tu/index.html
COPY --from=central /app/frontend/central/out/tu-santri/index.html frontend/central/out/tu-santri/index.html
COPY --from=central /app/frontend/central/out/tu-santri-detail/index.html frontend/central/out/tu-santri-detail/index.html
COPY --from=central /app/frontend/central/out/tu-surat/index.html frontend/central/out/tu-surat/index.html
COPY --from=central /app/frontend/central/out/akuntan/index.html frontend/central/out/akuntan/index.html
COPY --from=central /app/frontend/central/out/akuntan-jurnal/index.html frontend/central/out/akuntan-jurnal/index.html
COPY --from=central /app/frontend/central/out/akuntan-akun/index.html frontend/central/out/akuntan-akun/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia/index.html frontend/central/out/ppdb-panitia/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-pendaftar/index.html frontend/central/out/ppdb-panitia-pendaftar/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-detail/index.html frontend/central/out/ppdb-panitia-detail/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-verifikasi/index.html frontend/central/out/ppdb-panitia-verifikasi/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-keputusan/index.html frontend/central/out/ppdb-panitia-keputusan/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-jadwal/index.html frontend/central/out/ppdb-panitia-jadwal/index.html
COPY --from=central /app/frontend/central/out/ppdb-panitia-hasil/index.html frontend/central/out/ppdb-panitia-hasil/index.html
COPY --from=central /app/frontend/central/out/santri-app/index.html frontend/central/out/santri-app/index.html
COPY --from=central /app/frontend/central/out/santri-app-jadwal/index.html frontend/central/out/santri-app-jadwal/index.html
COPY --from=central /app/frontend/central/out/santri-app-hafalan/index.html frontend/central/out/santri-app-hafalan/index.html
COPY --from=central /app/frontend/central/out/santri-app-keuangan/index.html frontend/central/out/santri-app-keuangan/index.html
COPY --from=central /app/frontend/central/out/santri-app-izin/index.html frontend/central/out/santri-app-izin/index.html
COPY --from=central /app/frontend/central/out/santri-app-pengumuman/index.html frontend/central/out/santri-app-pengumuman/index.html
COPY --from=central /app/frontend/central/out/portal-wali/index.html frontend/central/out/portal-wali/index.html
COPY --from=central /app/frontend/central/out/portal-wali-keuangan/index.html frontend/central/out/portal-wali-keuangan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-akademik/index.html frontend/central/out/portal-wali-akademik/index.html
COPY --from=central /app/frontend/central/out/portal-wali-izin/index.html frontend/central/out/portal-wali-izin/index.html
COPY --from=central /app/frontend/central/out/portal-wali-hafalan/index.html frontend/central/out/portal-wali-hafalan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-kegiatan/index.html frontend/central/out/portal-wali-kegiatan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-kesehatan/index.html frontend/central/out/portal-wali-kesehatan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-profil/index.html frontend/central/out/portal-wali-profil/index.html
COPY --from=central /app/frontend/central/out/portal-wali-tabungan/index.html frontend/central/out/portal-wali-tabungan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-login/index.html frontend/central/out/portal-wali-login/index.html
COPY --from=central /app/frontend/central/out/portal-wali-aktivasi/index.html frontend/central/out/portal-wali-aktivasi/index.html
COPY --from=central /app/frontend/central/out/portal-wali-lupa-password/index.html frontend/central/out/portal-wali-lupa-password/index.html
COPY --from=central /app/frontend/central/out/portal-wali-notifikasi/index.html frontend/central/out/portal-wali-notifikasi/index.html
COPY --from=central /app/frontend/central/out/akun/index.html frontend/central/out/akun/index.html
COPY --from=central /app/frontend/central/out/baitul-maal/index.html frontend/central/out/baitul-maal/index.html
COPY --from=central /app/frontend/central/out/baitul-maal-donasi/index.html frontend/central/out/baitul-maal-donasi/index.html
COPY --from=central /app/frontend/central/out/baitul-maal-program/index.html frontend/central/out/baitul-maal-program/index.html
COPY --from=central /app/frontend/central/out/baitul-maal-beasiswa/index.html frontend/central/out/baitul-maal-beasiswa/index.html
COPY --from=central /app/frontend/central/out/portal-guru/index.html frontend/central/out/portal-guru/index.html
COPY --from=central /app/frontend/central/out/portal-guru-presensi/index.html frontend/central/out/portal-guru-presensi/index.html
COPY --from=central /app/frontend/central/out/portal-guru-setoran/index.html frontend/central/out/portal-guru-setoran/index.html
COPY --from=central /app/frontend/central/out/portal-guru-setoran-form/index.html frontend/central/out/portal-guru-setoran-form/index.html
COPY --from=central /app/frontend/central/out/portal-guru-slip/index.html frontend/central/out/portal-guru-slip/index.html
COPY --from=central /app/frontend/central/out/portal-guru-pesan/index.html frontend/central/out/portal-guru-pesan/index.html
COPY --from=central /app/frontend/central/out/portal-guru-disiplin/index.html frontend/central/out/portal-guru-disiplin/index.html
COPY --from=central /app/frontend/central/out/portal-guru-disiplin-catat/index.html frontend/central/out/portal-guru-disiplin-catat/index.html
COPY --from=central /app/frontend/central/out/portal-guru-disiplin-poin/index.html frontend/central/out/portal-guru-disiplin-poin/index.html
COPY --from=central /app/frontend/central/out/portal-guru-izin/index.html frontend/central/out/portal-guru-izin/index.html
COPY --from=central /app/frontend/central/out/portal-guru-kitab/index.html frontend/central/out/portal-guru-kitab/index.html
COPY --from=central /app/frontend/central/out/portal-guru-kitab-form/index.html frontend/central/out/portal-guru-kitab-form/index.html
COPY --from=central /app/frontend/central/out/portal-guru-nilai/index.html frontend/central/out/portal-guru-nilai/index.html
COPY --from=central /app/frontend/central/out/portal-guru-nilai-grid/index.html frontend/central/out/portal-guru-nilai-grid/index.html
COPY --from=central /app/frontend/central/out/portal-guru-ujian/index.html frontend/central/out/portal-guru-ujian/index.html
COPY --from=central /app/frontend/central/out/portal-guru-ujian-pengawas/index.html frontend/central/out/portal-guru-ujian-pengawas/index.html
COPY --from=central /app/frontend/central/out/portal-guru-ujian-koreksi/index.html frontend/central/out/portal-guru-ujian-koreksi/index.html
COPY --from=central /app/frontend/central/out/portal-guru-wali-kelas/index.html frontend/central/out/portal-guru-wali-kelas/index.html
COPY --from=central /app/frontend/central/out/portal-guru-wali-kelas-detail/index.html frontend/central/out/portal-guru-wali-kelas-detail/index.html
COPY --from=central /app/frontend/central/out/portal-guru-gerbang/index.html frontend/central/out/portal-guru-gerbang/index.html
COPY --from=central /app/frontend/central/out/portal-guru-simaan/index.html frontend/central/out/portal-guru-simaan/index.html
COPY --from=central /app/frontend/central/out/portal-guru-munaqasyah/index.html frontend/central/out/portal-guru-munaqasyah/index.html
COPY --from=central /app/frontend/central/out/santri-app-login/index.html frontend/central/out/santri-app-login/index.html
COPY --from=central /app/frontend/central/out/santri-app-pengurus/index.html frontend/central/out/santri-app-pengurus/index.html
COPY --from=central /app/frontend/central/out/santri-app-pengurus-pelanggaran/index.html frontend/central/out/santri-app-pengurus-pelanggaran/index.html
COPY --from=central /app/frontend/central/out/santri-app-pengurus-kegiatan/index.html frontend/central/out/santri-app-pengurus-kegiatan/index.html
COPY --from=central /app/frontend/central/out/santri-app-ujian/index.html frontend/central/out/santri-app-ujian/index.html
COPY --from=central /app/frontend/central/out/santri-app-ujian-kerjakan/index.html frontend/central/out/santri-app-ujian-kerjakan/index.html
COPY --from=central /app/frontend/central/out/portal-wali-jenguk/index.html frontend/central/out/portal-wali-jenguk/index.html
COPY --from=central /app/frontend/central/out/portal-wali-pembayaran/index.html frontend/central/out/portal-wali-pembayaran/index.html
COPY --from=central /app/frontend/central/out/portal-wali-bayar/index.html frontend/central/out/portal-wali-bayar/index.html
COPY --from=central /app/frontend/central/out/portal-wali-topup/index.html frontend/central/out/portal-wali-topup/index.html
COPY --from=central /app/frontend/central/out/portal-wali-topup-instruksi/index.html frontend/central/out/portal-wali-topup-instruksi/index.html
COPY --from=central /app/frontend/central/out/portal-wali-topup-sukses/index.html frontend/central/out/portal-wali-topup-sukses/index.html
COPY --from=central /app/frontend/central/out/uks-catat/index.html frontend/central/out/uks-catat/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa/index.html frontend/central/out/keuangan-pwa/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa-belanja/index.html frontend/central/out/keuangan-pwa-belanja/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa-pemasukan/index.html frontend/central/out/keuangan-pwa-pemasukan/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa-dasbor/index.html frontend/central/out/keuangan-pwa-dasbor/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa-slip/index.html frontend/central/out/keuangan-pwa-slip/index.html
COPY --from=central /app/frontend/central/out/keuangan-pwa-setor/index.html frontend/central/out/keuangan-pwa-setor/index.html
COPY --from=central /app/frontend/central/out/pengabdian/index.html frontend/central/out/pengabdian/index.html
COPY --from=central /app/frontend/central/out/pengabdian-jadwal/index.html frontend/central/out/pengabdian-jadwal/index.html
COPY --from=central /app/frontend/central/out/pengabdian-presensi/index.html frontend/central/out/pengabdian-presensi/index.html
COPY --from=central /app/frontend/central/out/pengabdian-laporan/index.html frontend/central/out/pengabdian-laporan/index.html
COPY --from=central /app/frontend/central/out/pengabdian-profil/index.html frontend/central/out/pengabdian-profil/index.html
COPY --from=central /app/frontend/central/out/pengasuhan/index.html frontend/central/out/pengasuhan/index.html
COPY --from=central /app/frontend/central/out/pengasuhan-presensi/index.html frontend/central/out/pengasuhan-presensi/index.html
COPY --from=central /app/frontend/central/out/pengasuhan-izin/index.html frontend/central/out/pengasuhan-izin/index.html
COPY --from=central /app/frontend/central/out/pengasuhan-penempatan/index.html frontend/central/out/pengasuhan-penempatan/index.html
COPY --from=central /app/frontend/central/out/pengasuhan-disiplin/index.html frontend/central/out/pengasuhan-disiplin/index.html
COPY --from=central /app/frontend/central/out/pengasuhan-disiplin-catat/index.html frontend/central/out/pengasuhan-disiplin-catat/index.html
COPY --from=central /app/frontend/central/out/pos-kantin/index.html frontend/central/out/pos-kantin/index.html
COPY --from=central /app/frontend/central/out/pos-kantin-kasir/index.html frontend/central/out/pos-kantin-kasir/index.html
COPY --from=central /app/frontend/central/out/pos-kantin-tabungan/index.html frontend/central/out/pos-kantin-tabungan/index.html
COPY --from=central /app/frontend/central/out/pos-kantin-riwayat/index.html frontend/central/out/pos-kantin-riwayat/index.html
COPY --from=central /app/frontend/central/out/jemaah-login/index.html frontend/central/out/jemaah-login/index.html
COPY --from=central /app/frontend/central/out/jemaah-daftar/index.html frontend/central/out/jemaah-daftar/index.html
COPY --from=central /app/frontend/central/out/jemaah-aktivasi/index.html frontend/central/out/jemaah-aktivasi/index.html
COPY --from=central /app/frontend/central/out/jemaah-lupa-password/index.html frontend/central/out/jemaah-lupa-password/index.html
COPY --from=central /app/frontend/central/out/keuangan/index.html frontend/central/out/keuangan/index.html
COPY --from=central /app/frontend/central/out/keuangan-penerimaan-tagihan/index.html frontend/central/out/keuangan-penerimaan-tagihan/index.html
COPY --from=central /app/frontend/central/out/keuangan-penerimaan-verifikasi/index.html frontend/central/out/keuangan-penerimaan-verifikasi/index.html
COPY --from=central /app/frontend/central/out/keuangan-penerimaan-loket/index.html frontend/central/out/keuangan-penerimaan-loket/index.html
COPY --from=central /app/frontend/central/out/keuangan-kas-tabungan/index.html frontend/central/out/keuangan-kas-tabungan/index.html
COPY --from=central /app/frontend/central/out/keuangan-kas-pos/index.html frontend/central/out/keuangan-kas-pos/index.html
COPY --from=central /app/frontend/central/out/keuangan-pengeluaran-approval/index.html frontend/central/out/keuangan-pengeluaran-approval/index.html
COPY --from=central /app/frontend/central/out/keuangan-pengeluaran-payroll/index.html frontend/central/out/keuangan-pengeluaran-payroll/index.html
COPY --from=central /app/frontend/central/out/keuangan-ledger-jurnal/index.html frontend/central/out/keuangan-ledger-jurnal/index.html
COPY --from=central /app/frontend/central/out/keuangan-ledger-anggaran/index.html frontend/central/out/keuangan-ledger-anggaran/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan/index.html frontend/central/out/keuangan-laporan/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-neraca-lr/index.html frontend/central/out/keuangan-laporan-neraca-lr/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-arus-kas/index.html frontend/central/out/keuangan-laporan-arus-kas/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-operasional/index.html frontend/central/out/keuangan-laporan-operasional/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-dana/index.html frontend/central/out/keuangan-laporan-dana/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-neraca-saldo/index.html frontend/central/out/keuangan-laporan-neraca-saldo/index.html
COPY --from=central /app/frontend/central/out/keuangan-pajak/index.html frontend/central/out/keuangan-pajak/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-psak109/index.html frontend/central/out/keuangan-laporan-psak109/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-isak35/index.html frontend/central/out/keuangan-laporan-isak35/index.html
COPY --from=central /app/frontend/central/out/keuangan-laporan-rekap-tahunan/index.html frontend/central/out/keuangan-laporan-rekap-tahunan/index.html
COPY --from=central /app/frontend/central/out/ppdb/index.html frontend/central/out/ppdb/index.html
COPY --from=central /app/frontend/central/out/ppdb-tracking/index.html frontend/central/out/ppdb-tracking/index.html
COPY --from=central /app/frontend/central/out/spmb-login/index.html frontend/central/out/spmb-login/index.html
COPY --from=central /app/frontend/central/out/spmb-aktivasi/index.html frontend/central/out/spmb-aktivasi/index.html
COPY --from=central /app/frontend/central/out/spmb-lupa-password/index.html frontend/central/out/spmb-lupa-password/index.html
COPY --from=central /app/frontend/central/out/spmb/index.html frontend/central/out/spmb/index.html
COPY --from=central /app/frontend/central/out/spmb-biodata/index.html frontend/central/out/spmb-biodata/index.html
COPY --from=central /app/frontend/central/out/spmb-berkas/index.html frontend/central/out/spmb-berkas/index.html
COPY --from=central /app/frontend/central/out/spmb-pengumuman/index.html frontend/central/out/spmb-pengumuman/index.html
COPY --from=central /app/frontend/central/out/spmb-tagihan/index.html frontend/central/out/spmb-tagihan/index.html
COPY --from=central /app/frontend/central/out/spmb-kartu-ujian/index.html frontend/central/out/spmb-kartu-ujian/index.html
COPY --from=central /app/frontend/central/out/spmb-daftar-ulang/index.html frontend/central/out/spmb-daftar-ulang/index.html
COPY --from=central /app/frontend/central/out/spmb-ujian/index.html frontend/central/out/spmb-ujian/index.html
COPY --from=central /app/frontend/central/out/spmb-ujian-kerjakan/index.html frontend/central/out/spmb-ujian-kerjakan/index.html
COPY --from=central /app/frontend/central/out/artikel-detail/index.html frontend/central/out/artikel-detail/index.html
COPY --from=central /app/frontend/central/out/preview-website/index.html frontend/central/out/preview-website/index.html
COPY --from=central /app/frontend/central/out/tu-catat-surat/index.html frontend/central/out/tu-catat-surat/index.html
COPY --from=central /app/frontend/central/out/tu-arsip/index.html frontend/central/out/tu-arsip/index.html
COPY --from=central /app/frontend/central/out/konselor/index.html frontend/central/out/konselor/index.html
COPY --from=central /app/frontend/central/out/konselor-sesi/index.html frontend/central/out/konselor-sesi/index.html
COPY --from=central /app/frontend/central/out/konselor-catat/index.html frontend/central/out/konselor-catat/index.html
COPY --from=central /app/frontend/central/out/uks/index.html frontend/central/out/uks/index.html
COPY --from=central /app/frontend/central/out/uks-kunjungan/index.html frontend/central/out/uks-kunjungan/index.html
COPY --from=central /app/frontend/central/out/uks-obat/index.html frontend/central/out/uks-obat/index.html
COPY --from=central /app/frontend/central/out/uks-rujukan/index.html frontend/central/out/uks-rujukan/index.html
COPY --from=central /app/frontend/central/out/uks-riwayat/index.html frontend/central/out/uks-riwayat/index.html
COPY --from=central /app/frontend/central/out/sarpras/index.html frontend/central/out/sarpras/index.html
COPY --from=central /app/frontend/central/out/sarpras-kerusakan/index.html frontend/central/out/sarpras-kerusakan/index.html
COPY --from=central /app/frontend/central/out/sarpras-piket/index.html frontend/central/out/sarpras-piket/index.html
COPY --from=central /app/frontend/central/out/kepegawaian/index.html frontend/central/out/kepegawaian/index.html
COPY --from=central /app/frontend/central/out/kepegawaian-pegawai/index.html frontend/central/out/kepegawaian-pegawai/index.html
COPY --from=central /app/frontend/central/out/kepegawaian-detail/index.html frontend/central/out/kepegawaian-detail/index.html
COPY --from=central /app/frontend/central/out/kepegawaian-absensi/index.html frontend/central/out/kepegawaian-absensi/index.html
COPY --from=central /app/frontend/central/out/kepegawaian-slip/index.html frontend/central/out/kepegawaian-slip/index.html
COPY --from=central /app/frontend/central/out/kepegawaian-cuti/index.html frontend/central/out/kepegawaian-cuti/index.html

# Override FrankenPHP default Caddyfile dengan konfigurasi on-demand TLS kita
COPY Caddyfile /etc/caddy/Caddyfile

# Live Chat AI dapat menunggu provider inference sampai batas gateway (120 detik).
# php.ini-production membawa batas web 30 detik, sehingga request chat terputus
# sebelum provider sempat mengembalikan jawaban. Nilai ini hanya berlaku untuk
# image aplikasi dan tetap memberi batas atas yang jelas.
RUN printf '%s\n' \
    'max_execution_time=180' \
    'default_socket_timeout=180' \
    > /usr/local/etc/php/conf.d/zz-pesantren-runtime.ini

# Pakai vendor/ dari stage cache (composer.lock sama) lalu cukup bangun autoloader
# optimal + package:discover (post-autoload-dump). MENGHINDARI composer install
# ulang dari nol setiap perubahan kode app — yang sebelumnya mengunduh seluruh
# paket lagi (rapuh terhadap blip download GitHub/codeload, mis. HTTP 400).
COPY --from=vendor /app/vendor vendor
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# Buat direktori temp Livewire (disk 'livewire-tmp', lihat config/filesystems.php).
# Direktori ini tidak ada di git (file-nya di-gitignore). Tanpa ini,
# Storage::disk('livewire-tmp')->put() gagal senyap (throw:false) →
# Livewire tidak bisa size() → loop "Menunggu ukuran berkas" tanpa henti.
RUN mkdir -p storage/app/livewire-tmp \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80 443

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
