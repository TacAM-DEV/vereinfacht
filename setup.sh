#!/usr/bin/env bash
# Sets up a local environment of vereinfacht.
#
#   ./setup.sh                 development (frontend via "npm run dev" on :3000)
#   ./setup.sh --production    additionally builds and starts the production
#                              frontend image on :3003
#
# Without an option the script asks interactively (defaults to development).
# Note: both modes are meant for local use only. The database is seeded with
# fake data and default passwords, so this is not a server deployment.
#
# Safe to run again: existing env files are kept, the database is re-seeded
# and a fresh dev API token is written into the frontend and e2e config.
set -euo pipefail

cd "$(dirname "$0")"

MODE=""
for arg in "$@"; do
    case "$arg" in
        --production) MODE=production ;;
        --development) MODE=development ;;
        -h|--help) sed -n '2,13p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Unknown option: $arg (see ./setup.sh --help)"; exit 1 ;;
    esac
done

if [ -z "$MODE" ]; then
    if [ -t 0 ]; then
        echo "Which setup do you want?"
        echo "  1) development (default) - frontend via npm run dev on http://localhost:3000"
        echo "  2) production            - additionally the production frontend build on http://localhost:3003"
        read -r -p "Choose [1/2]: " choice
        case "$choice" in 2) MODE=production ;; *) MODE=development ;; esac
    else
        MODE=development
    fi
fi

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }

command -v docker >/dev/null || { echo "Docker is required: https://docs.docker.com/get-docker/"; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "Docker Compose v2 is required (docker compose)."; exit 1; }

echo "Setup mode: $MODE"

step "Writing .env with USER_ID / GROUP_ID"
if [ ! -f .env ]; then
    uid="$(id -u)"; gid="$(id -g)"
    # uid/gid 0 already exist in the images (root), fall back to the Dockerfile default.
    [ "$uid" = 0 ] && uid=1001
    [ "$gid" = 0 ] && gid=1001
    printf 'USER_ID=%s\nGROUP_ID=%s\n' "$uid" "$gid" > .env
else
    echo ".env already exists, keeping it"
fi

step "Building and starting containers (first run takes a while)"
# Only the services needed for development. The production frontend image is
# built later (it needs the API token), the e2e container can be started separately.
docker compose up -d --build database mailpit api api-docs tooling

tooling() { docker compose exec -T tooling bash -c "$1"; }

step "Setting up API"
tooling "cd api \
    && composer install --no-interaction \
    && { [ -f .env ] || cp .env.example .env; } \
    && { grep -q '^APP_KEY=.\+' .env || php artisan key:generate; }"

step "Waiting for database"
until tooling "cd api && php artisan db:show >/dev/null 2>&1"; do
    sleep 2
    echo "still waiting..."
done

tooling "cd api \
    && php artisan migrate:fresh --seeder=FakeDatabaseSeeder --force \
    && php artisan filament:assets \
    && npm ci \
    && npm run build"

step "Creating dev API token"
TOKEN="$(tooling "cd api && php artisan dev:token" | tail -n1 | tr -d '\r')"

step "Setting up web frontend"
# Sanctum tokens look like "1|abc...", so "#" is used as sed delimiter.
# Editing happens inside the container, because the files may be owned by its user.
tooling "cd web_application \
    && { [ -f .env.local ] || cp .env.local.example .env.local; } \
    && sed -i 's#^API_BEARER_TOKEN=.*#API_BEARER_TOKEN=${TOKEN}#' .env.local \
    && npm ci"

step "Writing token for e2e tests"
printf '{\n    "apiBearerToken": "%s"\n}\n' "$TOKEN" > e2e/cypress.env.json

step "Restarting API so it picks up the new configuration"
docker compose restart api

if [ "$MODE" = production ]; then
    # The container reads web_application/.env.local at start (env_file in docker-compose.yml),
    # so this has to run after the token is written.
    step "Building and starting production frontend"
    docker compose up -d --build web_application
fi

cat <<'EOF'

Done!

Start the frontend dev server:
    docker compose exec tooling bash -c "cd web_application && npm run dev"

Then open:
    Club management  http://localhost:3000   club-admin-1@example.org / password
    Admin panel      http://localhost:3001   hello@vereinfacht.digital / password
    API docs         http://localhost:3002
    Mails (Mailpit)  http://localhost:3004
EOF

if [ "$MODE" = production ]; then
    echo "    Production frontend  http://localhost:3003   (rebuild after changes: docker compose up -d --build web_application)"
fi
