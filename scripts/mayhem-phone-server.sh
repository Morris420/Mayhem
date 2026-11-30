#!/usr/bin/env bash
# Runs Mayhem's backend on your Mac so the phone app (and the web app) can use it.
#
#   ./scripts/mayhem-phone-server.sh
#
# What it does:
#   1. checks Tailscale is running and finds your Mac's private https address (…ts.net)
#   2. `tailscale serve` -> that address forwards to Laravel on 127.0.0.1:8000
#      (only devices signed into YOUR Tailscale can reach it; it is not on the public internet)
#   3. runs `php artisan migrate` (new tables/columns from a git pull)
#   4. keeps the Mac awake while this script runs (caffeinate)
#   5. starts `php artisan serve` with 4 workers
# Stop with Ctrl+C. Before running this: start MySQL in XAMPP.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT/backend"

# --- Tailscale ---------------------------------------------------------------
# Prefer the Tailscale app's own command: a separate `tailscale` (e.g. from Homebrew) can talk
# to a different, empty Tailscale and report "no serve config".
TS=/Applications/Tailscale.app/Contents/MacOS/Tailscale
[ -x "$TS" ] || TS="$(command -v tailscale || true)"
if [ -z "$TS" ]; then
  echo "✗ Tailscale is not installed. Get it from https://tailscale.com/download/mac and sign in." >&2
  exit 1
fi
if ! STATUS="$("$TS" status --json 2>/dev/null)"; then
  echo "✗ Tailscale is not running or not signed in. Open the Tailscale app and sign in." >&2
  exit 1
fi
HOST="$(printf '%s' "$STATUS" | php -r '$s = json_decode(stream_get_contents(STDIN), true); echo rtrim($s["Self"]["DNSName"] ?? "", ".");')"
if [ -z "$HOST" ]; then
  echo "✗ Could not read this Mac's Tailscale name. Turn on MagicDNS in the Tailscale admin console (DNS tab)." >&2
  exit 1
fi
URL="https://$HOST"

echo "→ Forwarding $URL to Laravel (127.0.0.1:8000)"
if ! "$TS" serve --bg http://127.0.0.1:8000 >/dev/null; then
  echo "✗ tailscale serve failed. In the Tailscale admin console → DNS, enable MagicDNS and HTTPS Certificates, then run this again." >&2
  exit 1
fi

# --- Port 8000 free? ------------------------------------------------------------
if BUSY="$(lsof -nP -iTCP:8000 -sTCP:LISTEN 2>/dev/null | tail -n +2)" && [ -n "$BUSY" ]; then
  echo "✗ Port 8000 is already in use (probably an old 'php artisan serve' in another Terminal tab):" >&2
  echo "$BUSY" >&2
  echo "  Close that tab, or stop it with:  kill $(printf '%s' "$BUSY" | awk 'NR==1{print $2}')   then run this script again." >&2
  exit 1
fi

# --- Database ----------------------------------------------------------------
echo "→ Running migrations"
if ! php artisan migrate --force; then
  echo "✗ Migrations failed. Is MySQL running in XAMPP?" >&2
  exit 1
fi

# --- Google redirect reminder --------------------------------------------------
WANT="$URL/api/google/callback"
if ! grep -q "^GOOGLE_APP_REDIRECT_URI=$WANT\$" .env 2>/dev/null; then
  echo
  echo "! For Google Calendar in the phone app, put this line in backend/.env and restart this script:"
  echo "    GOOGLE_APP_REDIRECT_URI=$WANT"
  echo "  and add the same address in Google Cloud → Credentials → your OAuth client → Authorized redirect URIs."
fi

# --- Keep awake + serve ----------------------------------------------------------
caffeinate -i -s -w $$ &   # no idle sleep while this runs (closing the lid still sleeps a MacBook)

cleanup() { echo; echo "→ Stopping. (The phone app will show 'Can't reach your server' until you start this again.)"; }
trap cleanup EXIT

echo
echo "✓ Mayhem server running."
echo "  Phone app server address:  $URL"
echo "  Web app (on this Mac):     cd frontend && npm run dev  → http://localhost:5173"
echo
# --no-reload: needed for the 4 workers (several requests at once); restart this script after editing .env.
PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=127.0.0.1 --port=8000 --no-reload
