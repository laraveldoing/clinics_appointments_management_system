# syntax=docker/dockerfile:1.10

FROM dunglas/frankenphp:1.14.3-php8.3-bookworm@sha256:cc4156a7d18e28d6cd9f70263caf1577a7e78061dda7abb0388430c2d0a12c01 AS php-base

RUN install-php-extensions intl opcache pdo_pgsql zip

FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer-bin

FROM php-base AS app-build

WORKDIR /app

COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

COPY . .

RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && mkdir -p bootstrap/cache \
    && php artisan package:discover --ansi

FROM node:22-bookworm-slim@sha256:c88745c2d38bc82ba20d2bdfdb18423b1d2b8968dbcfc6dbae140044ed14b31e AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

FROM php-base AS runtime

WORKDIR /app

ENV XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

COPY --from=app-build /app /app
COPY --from=assets /app/public/build /app/public/build
COPY Caddyfile /etc/caddy/Caddyfile
COPY docker/start.sh /usr/local/bin/start.sh

RUN useradd --system --user-group app \
    && setcap -r /usr/local/bin/frankenphp \
    && chmod 0555 /usr/local/bin/start.sh \
    && mkdir -p /app/storage/app/public \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
        /config/caddy \
        /data/caddy \
    && chown -R app:app /app/storage /app/bootstrap/cache /config /data

USER app

ENTRYPOINT ["/usr/local/bin/start.sh"]
