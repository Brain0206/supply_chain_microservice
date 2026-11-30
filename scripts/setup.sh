#!/usr/bin/env bash
# Installs dependencies, creates missing .env files and databases, loads seed data.
# Existing .env values are kept. Pass --fresh to recreate the SQLite databases
# (the gateway's database, with its users, is always kept).
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT=$PWD
FRESH=${1:-}

# pun installs to ~/.pun/bin, which may not be on PATH yet.
PATH="$HOME/.pun/bin:$PATH"

for tool in php pun bun uv openssl; do
    command -v "$tool" >/dev/null || { echo "Missing required tool: $tool" >&2; exit 1; }
done

env_get() { # file key
    sed -n "s/^$2=//p" "$1" | tail -n1 | tr -d '"\r'
}

env_set() { # file key value
    if grep -q "^$2=" "$1"; then
        sed -i "s|^$2=.*|$2=$3|" "$1"
    else
        printf '%s=%s\n' "$2" "$3" >>"$1"
    fi
}

# Sets a key only when it is empty, missing or still a placeholder.
env_default() { # file key value
    case "$(env_get "$1" "$2")" in
        '' | replace-with*) env_set "$1" "$2" "$3" ;;
    esac
}

ensure_env() { [ -f "$1/.env" ] || cp "$1/.env.example" "$1/.env"; }
secret() { openssl rand -hex 32; }

echo "== gateway"
cd "$ROOT/ms_01_gateway"
# lcobucci/jwt does not yet declare support for PHP 8.6.
pun install --ignore-platform-req=php
bun install --frozen-lockfile
bun run build
ensure_env .
env_default .env DEMO_PASSWORD 'Demo-123!'
[ -n "$(env_get .env OWNER_PASSWORD)" ] || env_set .env OWNER_PASSWORD 'ChangeMe-123!'
[ -n "$(env_get .env APP_KEY)" ] || php artisan key:generate --force
[ -n "$(env_get .env JWT_SECRET)" ] || php artisan jwt:secret --force
# --force also creates database/gateway.sqlite when it does not exist yet.
php artisan migrate --seed --force
JWT_SECRET=$(env_get .env JWT_SECRET)

for service in ms_02_commodity ms_03_payment ms_04_retail; do
    echo "== $service"
    cd "$ROOT/$service"
    ensure_env .
    bun install --frozen-lockfile
    # The commodity API verifies gateway tokens, so the secrets must match.
    [ "$service" != ms_02_commodity ] || env_set .env JWT_SECRET "$JWT_SECRET"
    bun run setup-db $FRESH
done

echo "== ms_05_distribution"
cd "$ROOT/ms_05_distribution"
ensure_env .
uv sync --frozen
uv run setup_db.py $FRESH

echo "== ms_06_warehouse"
cd "$ROOT/ms_06_warehouse"
ensure_env .
for key in OWNER_TOKEN WAREHOUSE_MANAGER_TOKEN EVENT_CONSUMER_TOKEN; do env_default .env $key "$(secret)"; done
pun composer run setup-db ${FRESH:+-- "$FRESH"}

echo "== ms_07_supplier"
cd "$ROOT/ms_07_supplier"
ensure_env .
for key in OWNER_TOKEN SUPPLIER_ADMIN_TOKEN WAREHOUSE_MANAGER_TOKEN EVENT_CONSUMER_TOKEN; do env_default .env $key "$(secret)"; done
env_default .env SUPPLIER_ADMIN_ID 30000000-0000-4000-8000-000000000001
pun composer run setup-db ${FRESH:+-- "$FRESH"}

echo "== gateway: tokens for the web UI"
cd "$ROOT/ms_01_gateway"
env_set .env WAREHOUSE_OWNER_TOKEN "$(env_get ../ms_06_warehouse/.env OWNER_TOKEN)"
env_set .env WAREHOUSE_MANAGER_TOKEN "$(env_get ../ms_06_warehouse/.env WAREHOUSE_MANAGER_TOKEN)"
env_set .env SUPPLIER_OWNER_TOKEN "$(env_get ../ms_07_supplier/.env OWNER_TOKEN)"
env_set .env SUPPLIER_ADMIN_TOKEN "$(env_get ../ms_07_supplier/.env SUPPLIER_ADMIN_TOKEN)"
env_set .env SUPPLIER_WAREHOUSE_TOKEN "$(env_get ../ms_07_supplier/.env WAREHOUSE_MANAGER_TOKEN)"

echo
echo "Done. Start everything with scripts/dev.sh"
