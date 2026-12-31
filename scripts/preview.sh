#!/usr/bin/env bash
#
# Prepare and serve the app for the v0 preview.
#
# Usage: npm run preview
#
# Runs the steps from docs/LOCAL-SETUP.md only where they are missing, so it is
# safe to run on every start:
#   1. PHP 8.3 and Composer (installed automatically inside the v0 sandbox only)
#   2. composer install, .env + app key, SQLite database and demo data
#   3. frontend build
#   4. php artisan serve on 0.0.0.0:${PORT:-8000}
#
# Outside the v0 sandbox PHP 8.3 and Composer must already be installed; see
# docs/LOCAL-SETUP.md.

set -euo pipefail

REPO_ROOT=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
cd "$REPO_ROOT"

HOST="${HOST:-0.0.0.0}"
PORT="${PORT:-8000}"

log() { printf '[preview] %s\n' "$*"; }
fail() { printf '[preview] %s\n' "$*" >&2; exit 1; }

in_v0_sandbox() {
    [ -n "${V0_WORKSPACE_ROOT:-}" ] || [ -d /vercel/share ]
}

as_root() {
    if [ "$(id -u)" -eq 0 ]; then
        "$@"
    elif command -v sudo >/dev/null 2>&1; then
        sudo -n "$@"
    else
        return 1
    fi
}

install_php() {
    if ! in_v0_sandbox; then
        fail "PHP 8.3 is not installed. Follow docs/LOCAL-SETUP.md, then run this again."
    fi

    log "Installing PHP 8.3"
    if command -v dnf >/dev/null 2>&1; then
        as_root dnf install -y php8.3-cli php8.3-common php8.3-pdo php8.3-mbstring \
            php8.3-xml php8.3-zip php8.3-intl php8.3-bcmath php8.3-gd \
            php8.3-mysqlnd php8.3-sodium php8.3-process
    elif command -v apt-get >/dev/null 2>&1; then
        as_root apt-get update
        as_root env DEBIAN_FRONTEND=noninteractive apt-get install -y \
            php8.3-cli php8.3-mbstring php8.3-xml php8.3-zip php8.3-curl \
            php8.3-mysql php8.3-sqlite3 php8.3-intl php8.3-bcmath php8.3-gd
    else
        fail "PHP 8.3 is not installed. Follow docs/LOCAL-SETUP.md, then run this again."
    fi

    command -v php >/dev/null 2>&1 || fail "PHP was installed but 'php' is not on PATH."
}

install_composer() {
    if ! in_v0_sandbox; then
        fail "Composer is not installed. Follow docs/LOCAL-SETUP.md, then run this again."
    fi

    log "Installing Composer"
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    php /tmp/composer-setup.php --install-dir=/tmp --filename=composer --quiet
    rm -f /tmp/composer-setup.php

    if as_root mv /tmp/composer /usr/local/bin/composer 2>/dev/null; then
        as_root chmod +x /usr/local/bin/composer
    else
        mkdir -p "$HOME/.local/bin"
        mv /tmp/composer "$HOME/.local/bin/composer"
        chmod +x "$HOME/.local/bin/composer"
        export PATH="$HOME/.local/bin:$PATH"
    fi
    hash -r
}

if ! command -v php >/dev/null 2>&1; then
    install_php
fi

if ! command -v composer >/dev/null 2>&1; then
    install_composer
fi

if [ ! -d vendor ]; then
    log "Installing PHP dependencies"
    composer install --no-interaction --no-progress
fi

if [ ! -f .env ]; then
    log "Creating .env"
    cp .env.example .env
fi

if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --no-interaction
fi

if grep -qE '^DB_CONNECTION=sqlite[[:space:]]*$' .env; then
    if [ ! -f database/database.sqlite ]; then
        touch database/database.sqlite
        log "Created database/database.sqlite"
    fi

    php artisan migrate --force --no-interaction

    users=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::query()->count();
    ')

    if [ "$users" = "0" ]; then
        log "Seeding demo data"
        php artisan db:seed --class=InteractiveDemoSeeder --force --no-interaction
    fi
fi

if [ ! -d node_modules ]; then
    log "Installing Node dependencies"
    npm ci --no-audit --no-fund
fi

if [ ! -f public/hot ]; then
    log "Building frontend assets"
    npm run build
fi

log "Serving http://${HOST}:${PORT}"
exec php artisan serve --host="$HOST" --port="$PORT"
