# Build from the repository root so the local design-system path repository is available.
# Pin FRANKENPHP_IMAGE to an approved digest for each release build.
ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1-php8.3-bookworm@sha256:d46fef2548880615242a25abfde8a8d36dd76ae328e513f43aa18363062180f6

FROM ${FRANKENPHP_IMAGE} AS php-base

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions bcmath gd intl opcache pcntl pdo_pgsql zip \
    && printf '%s\n' \
        'memory_limit=256M' \
        'upload_max_filesize=12M' \
        'post_max_size=16M' \
        'opcache.enable=1' \
        'opcache.validate_timestamps=0' \
        'opcache.max_accelerated_files=20000' \
        > "$PHP_INI_DIR/conf.d/zz-platform-v2.ini"

COPY --from=composer:2.11.3@sha256:0049ce90b432795bf413a738b073963ada1a689e1a8708104684baafe94586ec /usr/bin/composer /usr/local/bin/composer

FROM php-base AS vendor

# Composer scripts bootstrap Laravel during image assembly; keep this stage in
# the local environment so the runtime-only production guard does not require
# deployment secrets while dependencies are being installed.
ENV APP_ENV=local APP_DEBUG=false

WORKDIR /workspace/apps/platform-v2
COPY apps/platform-v2/ /workspace/apps/platform-v2/
COPY packages/pesantren-design-system/ /workspace/packages/pesantren-design-system/

RUN composer install --no-dev --prefer-dist --no-progress --classmap-authoritative

FROM node:24-bookworm-slim@sha256:873f586f3794f52281bd039bf02c048a0be08fde619338f9941bad1eb6b34530 AS assets

WORKDIR /workspace/apps/platform-v2
COPY apps/platform-v2/package.json apps/platform-v2/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY apps/platform-v2/vite.config.js ./vite.config.js
COPY apps/platform-v2/app/ ./app/
COPY apps/platform-v2/routes/ ./routes/
COPY apps/platform-v2/resources/ ./resources/
COPY apps/platform-v2/public/ ./public/
COPY apps/platform-v2/public/images/landing/pesantren-campus.webp ./public/images/landing/pesantren-campus.webp
COPY packages/pesantren-design-system/resources/ /workspace/packages/pesantren-design-system/resources/
RUN test -s ./public/images/landing/pesantren-campus.webp && npm run build

FROM php-base AS runtime

ARG VCS_REF=unknown
LABEL org.opencontainers.image.title="Pesantren.online platform v2" \
      org.opencontainers.image.source="https://github.com/brontolano/pesantren-platform" \
      org.opencontainers.image.revision="$VCS_REF"

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

WORKDIR /workspace/apps/platform-v2

COPY --from=vendor /workspace/apps/platform-v2/ /workspace/apps/platform-v2/
COPY --from=vendor /workspace/packages/pesantren-design-system/ /workspace/packages/pesantren-design-system/
COPY --from=assets /workspace/apps/platform-v2/public/build/ /workspace/apps/platform-v2/public/build/
COPY --from=assets /workspace/apps/platform-v2/public/images/landing/pesantren-campus.webp /workspace/apps/platform-v2/public/images/landing/pesantren-campus.webp
COPY apps/platform-v2/Caddyfile /etc/frankenphp/Caddyfile

RUN mkdir -p \
        storage/app/private/tenants \
        storage/app/public \
        storage/app/livewire-tmp \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /config \
        /data \
    && frankenphp validate --config /etc/frankenphp/Caddyfile --adapter caddyfile \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache /config /data

RUN test -s public/images/landing/pesantren-campus.webp

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=45s --retries=3 \
    CMD php -r '$body = @file_get_contents("http://127.0.0.1:8080/up"); $status = $http_response_header[0] ?? ""; exit($body !== false && str_contains($status, " 200 ") ? 0 : 1);'

