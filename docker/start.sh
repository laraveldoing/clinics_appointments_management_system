#!/bin/sh
set -eu

: "${PORT:?Render did not provide PORT}"
: "${APP_KEY:?Set APP_KEY in the Render environment}"
: "${DB_URL:?Set DB_URL in the Render environment}"
: "${DB_SSLMODE:?Set DB_SSLMODE=require in the Render environment}"

: "${DB_CONNECTION:=pgsql}"
export DB_CONNECTION

case "$PORT" in
    ''|*[!0-9]*)
        printf '%s\n' 'PORT must be a numeric TCP port.' >&2
        exit 1
        ;;
esac

if [ "$DB_CONNECTION" != "pgsql" ]; then
    printf '%s\n' 'DB_CONNECTION must be pgsql.' >&2
    exit 1
fi

if [ "${RENDER:-}" = "true" ] && [ "$DB_SSLMODE" != "require" ]; then
    printf '%s\n' 'DB_SSLMODE must be require on Render.' >&2
    exit 1
fi

export APP_ENV=production
export APP_DEBUG=false
export SESSION_SECURE_COOKIE=true
export SERVER_NAME=":${PORT}"

if [ "${RENDER:-}" = "true" ]; then
    : "${RENDER_EXTERNAL_URL:?Render did not provide RENDER_EXTERNAL_URL}"
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

php artisan demo:bootstrap --no-interaction

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
