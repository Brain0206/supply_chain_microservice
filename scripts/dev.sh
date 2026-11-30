#!/usr/bin/env bash
# Starts the gateway (API and web UI) and the six service APIs on 127.0.0.1.
# Ctrl+C stops them all. Logs are written to logs/.
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT=$PWD
mkdir -p logs
# pun installs to ~/.pun/bin, which may not be on PATH yet.
PATH="$HOME/.pun/bin:$PATH"
command -v pun >/dev/null || { echo "Missing required tool: pun" >&2; exit 1; }

set -m # each background job gets its own process group, so children are stopped too
pids=()
stop() {
    trap - EXIT INT TERM
    for pid in "${pids[@]}"; do kill -- "-$pid" 2>/dev/null || true; done
}
trap stop EXIT INT TERM

start() { # name directory command...
    local name=$1 dir=$2
    shift 2
    (cd "$ROOT/$dir" && exec "$@") >"logs/$name.log" 2>&1 &
    pids+=($!)
}

# Several workers so one slow page does not block API clients.
start gateway ms_01_gateaway env PHP_CLI_SERVER_WORKERS=4 pun composer run serve
start commodity ms_02_commodity bun server.js
start payment ms_03_payment bun server.js
start retail ms_04_retail bun src/server.js
start distribution ms_05_distribution uv run app.py
start warehouse ms_06_warehouse pun composer run serve
start supplier ms_07_supplyer pun composer run serve

cat <<'MSG'
Web UI and API gateway  http://127.0.0.1:8000

Service APIs: commodity :8081, payment :8082, retail :8083,
distribution :8084, warehouse :8085, supplier :8086

Logs in logs/. Press Ctrl+C to stop.
MSG
wait
