#!/usr/bin/env bash
set -euo pipefail

umask 0027

DEPLOY_DIR="${DEPLOY_DIR:-/var/www/ladyneli-web}"
TARGET_SHA="${1:-}"
OCTANE_SERVICE="${OCTANE_SERVICE:-ladyneli-web-octane.service}"
QUEUE_SERVICE="${QUEUE_SERVICE:-ladyneli-web-queue.service}"
OCTANE_LOCAL_URL="${OCTANE_LOCAL_URL:-http://127.0.0.1:8000}"

cd "$DEPLOY_DIR"

if [[ ! -f .env ]]; then
    echo "ERROR: $DEPLOY_DIR/.env is missing" >&2
    exit 1
fi

PREV_SHA="${PREV_SHA:-$(git rev-parse HEAD 2>/dev/null || true)}"

echo "==> Fetching latest changes from origin"
git fetch --prune origin

if [[ -n "$TARGET_SHA" ]]; then
    echo "==> Checking out commit $TARGET_SHA"
    git checkout --force "$TARGET_SHA"
else
    echo "==> Updating to origin/main"
    git checkout --force main
    git reset --hard origin/main
fi

DEPLOYED_SHA="$(git rev-parse HEAD)"

echo "==> Installing production Composer dependencies"
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo "==> Syncing FrankenPHP worker script"
cp -f vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php
chmod 0640 public/frankenphp-worker.php

echo "==> Building frontend assets"
npm ci --no-audit --no-fund
npm run build

echo "==> Ensuring runtime directories and permissions"
mkdir -p \
    bootstrap/cache \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs

find storage bootstrap/cache -user "$(id -un)" -type d -exec chmod 2770 {} +
find storage bootstrap/cache -user "$(id -un)" -type f -exec chmod u+rw,g+rw,o-rwx {} +

echo "==> Publishing public storage link and Filament assets"
php8.5 artisan storage:link --no-interaction >/dev/null 2>&1 || true
php8.5 artisan filament:assets --no-interaction

echo "==> Running Laravel migrations and caches"
(
    umask 0007
    php8.5 artisan migrate --force --no-interaction
    php8.5 artisan db:seed --class=SiteContentSeeder --force --no-interaction
    php8.5 artisan optimize:clear --no-interaction
    php8.5 artisan optimize --no-interaction
    php8.5 artisan filament:cache-components --no-interaction || true
)

CADDYFILE_CHANGED=0
if [[ -n "$PREV_SHA" && "$PREV_SHA" != "$DEPLOYED_SHA" ]]; then
    if ! git diff --quiet "$PREV_SHA" "$DEPLOYED_SHA" -- deploy/Caddyfile; then
        CADDYFILE_CHANGED=1
    fi
fi

if systemctl is-active --quiet "$OCTANE_SERVICE" && [[ "$CADDYFILE_CHANGED" -eq 0 ]]; then
    echo "==> Reloading $OCTANE_SERVICE (zero-downtime Octane worker reload)"
    sudo /usr/bin/systemctl reload "$OCTANE_SERVICE"
else
    echo "==> Restarting $OCTANE_SERVICE"
    sudo /usr/bin/systemctl restart "$OCTANE_SERVICE"
fi

if systemctl list-unit-files "$QUEUE_SERVICE" >/dev/null 2>&1; then
    echo "==> Restarting $QUEUE_SERVICE"
    sudo /usr/bin/systemctl restart "$QUEUE_SERVICE"
fi

echo "==> Waiting for local Octane healthcheck ($OCTANE_LOCAL_URL/up)"
healthy=0
for _ in $(seq 1 30); do
    code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 3 "${OCTANE_LOCAL_URL}/up" || true)"
    if [[ "$code" == "200" ]]; then
        healthy=1
        break
    fi
    sleep 0.5
done

if [[ "$healthy" -ne 1 ]]; then
    echo "ERROR: Octane healthcheck failed at ${OCTANE_LOCAL_URL}/up" >&2
    exit 1
fi

echo "deployed=$DEPLOYED_SHA"
