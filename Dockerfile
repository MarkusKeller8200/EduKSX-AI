# EduKSX-AI – Produktions-Image (Aufbau wie EduKSX-Registry)
# Build: Composer und Node bauen Abhängigkeiten und Frontend; Laufzeit: PHP 8.5 und Apache.
# Basis-Images per Digest festgelegt: Jeder Build nimmt dieselbe Basis, neue Stände schlägt Dependabot als PR vor.

# ---------- Werkzeuge für den Build ----------
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS node

# ---------- Build ----------
FROM php:8.5-cli@sha256:50449b46baf90d8009a86cfd34d166d89c9a1b04cb44450f9e736dd9bde541bb AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

# Erweiterungen, die es erst im Laufzeit-Image gibt; der Build braucht sie nicht
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist \
    --ignore-platform-req=ext-zip --ignore-platform-req=ext-pdo_pgsql --ignore-platform-req=ext-pcntl

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && npm run build \
    && rm -rf node_modules

# ---------- Laufzeit ----------
FROM php:8.5-apache@sha256:482f5e761acf3dae9115046094165205ec33f6492de9d0f1fc714a634f2b2d5e AS app

# zip: Word- und Excel-Dateien lesen; pcntl: Zeitlimit der Aufträge im Hintergrund.
# Kopfzeilen, die auch eduksx/core setzt, genau einmal für alle Antworten; HSTS nur über HTTPS (auch hinter dem Proxy).
# Zugriffsprotokoll ohne Abfrageteil und Herkunft: Dort stehen Suchwörter, der Link zum Setzen des Passworts und der Code
# der Anmeldung über EduKSX-Ident. /up und /version.json nicht protokollieren.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libpq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install zip pdo_pgsql pcntl \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's#^(\s*CustomLog \S+ )combined$#\1ohneabfrage env=!dontlog#' /etc/apache2/sites-available/000-default.conf \
    && grep -q 'ohneabfrage env=!dontlog' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        'ServerName localhost' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        'SetEnvIf Request_URI "^/(up|version\.json)$" dontlog' \
        'LogFormat "%h %l - %t \"%m %U %H\" %>s %O" ohneabfrage' \
        '<Directory /var/www/html/public>' \
        '    AllowOverride All' \
        '</Directory>' \
        'Header onsuccess unset X-Content-Type-Options' \
        'Header always set X-Content-Type-Options "nosniff"' \
        'Header onsuccess unset Referrer-Policy' \
        'Header always set Referrer-Policy "strict-origin-when-cross-origin"' \
        'Header onsuccess unset Permissions-Policy' \
        'Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()"' \
        'Header onsuccess unset Strict-Transport-Security' \
        'Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" "expr=%{req:X-Forwarded-Proto} =~ /^https$/ || %{HTTPS} =~ /^on$/"' \
        '<LocationMatch "^/build/assets/">' \
        '    Header set Cache-Control "public, max-age=31536000, immutable"' \
        '</LocationMatch>' \
        > /etc/apache2/conf-enabled/zz-ai.conf \
    && apache2ctl -t \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php=Off' \
        'upload_max_filesize=25M' \
        'post_max_size=55M' \
        'memory_limit=512M' \
        'opcache.enable=1' \
        'opcache.validate_timestamps=0' \
        > "$PHP_INI_DIR/conf.d/ai.ini"

WORKDIR /var/www/html
COPY --from=build --chown=www-data:www-data /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/ai-entrypoint
RUN chmod +x /usr/local/bin/ai-entrypoint

ARG AI_BUILD=""
ENV AI_BUILD=$AI_BUILD \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    DB_QUEUE_RETRY_AFTER=660 \
    DB_CONNECTION=pgsql

EXPOSE 80
VOLUME /var/www/html/storage
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --start-interval=2s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["ai-entrypoint"]
CMD ["apache2-foreground"]
