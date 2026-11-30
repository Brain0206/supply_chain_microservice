# ms_01 Gateway (Laravel)

Web UI (Livewire) for all services plus the gateway API: JWT auth, RBAC (spatie/laravel-permission), reverse proxy to the internal services, rate limiting, `X-Correlation-Id`, and audit log. Spec: [documentation/software_requirement_specification.md](documentation/software_requirement_specification.md).

All PHP files use `declare(strict_types=1);`. Dependencies, formatting and analysis go through [Pun](https://punphp.com/docs) (`pun.toml`).

## Setup

```
pun install --ignore-platform-req=php   # lcobucci/jwt does not declare PHP 8.6 yet
bun install && bun run build            # UI assets (Tailwind + daisyUI); `bun run dev` while editing
cp .env.example .env && php artisan key:generate && php artisan jwt:secret
# set OWNER_PASSWORD, UPSTREAM_* in .env
php artisan migrate --seed      # creates database/gateway.sqlite; roles, permissions, initial OWNER
pun composer run serve          # http://127.0.0.1:8000
pun composer run test           # SQLite in-memory
```

## Web UI

Served at `/` (session login with the same users as the API). Styled with [daisyUI](https://daisyui.com): right-hand drawer sidebar (the navbar button toggles it; open by default from 1024px) and a light/dark swap saved in the browser; shared parts are in `resources/views/components/`. Below 768px tables show as cards (`x-table` plus a `data-label` on every `td`). Add/edit forms are modals (`x-modal`, opened by `Page::openForm()`), and any element with `data-confirm="..."` asks for confirmation before its `wire:click` runs. Notifications are [Flux](https://fluxui.dev/components/toast) toasts at the top left: set `$this->notice` or `$this->failure` and `Page::rendering()` sends them; validation errors stay beside the form. Pages are Livewire components in `app/Livewire/<Service>/`; menu and per-page roles are in `config/ui.php`. Each page calls its service at `UPSTREAM_*` directly (not through the proxy). Warehouse and supplier tokens come from `WAREHOUSE_*_TOKEN` / `SUPPLIER_*_TOKEN` in `.env`, filled by `../scripts/setup.sh`; commodity receives a JWT for the signed-in user. Run the whole system as described in the [root README](../README.md).

## Behaviour

- `POST /api/auth/login|refresh|logout`: access token 15 min (JWT HS256, claims `role`, `retail_id`, `warehouse_id`, `supplier_id`); refresh token 7 days, opaque, stored as SHA-256 hash, rotated on every refresh.
- `/api/users` CRUD: role `OWNER` only. Scoped roles require their id (`CASHIER`/`RETAIL_MANAGER` → `retail_id`, `WAREHOUSE_MANAGER` → `warehouse_id`, `SUPPLIER_ADMIN` → `supplier_id`).
- `/api/{commodity,payment,retail,distribution,warehouse,supplier}/*` are forwarded to `UPSTREAM_*` with the **same path** (`/api/<service>/...`) plus `X-User-Id`, `X-Role`, `X-Retail-Id` (and `X-Warehouse-Id`, `X-Supplier-Id`), `X-Correlation-Id`. The `Authorization` header is not forwarded. Upstream down → 502, timeout → 504.
- Permissions per service/method are in `config/gateway.php` (read = GET/HEAD, write = others; optional `write_rules` per first path segment) and seeded from `App\Enums\RoleName` (SRS section 11 matrix).
- `/api/payment/qris/callback` is public (signature verified by Payment).
- `GET /healthz` checks the database.

## systemd (example)

```
[Service]
WorkingDirectory=/opt/supply_chain/ms_01_gateway
ExecStart=/usr/bin/php artisan serve --host=127.0.0.1 --port=8080
Restart=always
```
(For production prefer php-fpm or Octane behind Ferron.)

## Testing

| Layer | Where | Style | What it checks |
|---|---|---|---|
| Unit | `tests/Unit` | whitebox | JWT claims/TTL, refresh-token hashing and rotation, argon2id, permission matrix, middleware internals (correlation-id sanitising, audit rows, write-permission rules), config consistency |
| Feature | `tests/Feature` | blackbox (API level) | Only HTTP requests and responses: login/refresh/logout, 401/403 RBAC matrix, user CRUD, validation, proxy headers/status mapping, rate limit |
| E2E | `scripts/e2e.sh` | blackbox (system level) | Real PHP server + real SQLite (throwaway file) + real stub upstream, driven by curl |

```
php artisan test                                              # Unit + Feature (SQLite in memory)
./scripts/e2e.sh                                              # E2E; needs curl and uv
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-text=cov.txt   # coverage (needs Xdebug or PCOV)
```
