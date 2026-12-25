#!/usr/bin/env bash
#
# Updates a server installation of vereinfacht – see docs/hosting.md.
#
#   scripts/update.sh           update to the latest version of the branch now
#   scripts/update.sh --check   for cron: tell the admin panel what is new and
#                               run an update if a super admin requested one
#
# Order: backup, fetch, build, restart, check. If the build fails, the running
# app is not touched. If the new version does not start, the previous images are
# started again. Database migrations are NOT undone by that.
#
# Settings (defaults below) can be overridden in .update.env next to
# docker-compose.prod.yml. The admin panel cannot change any of them.

set -uo pipefail

SOURCE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

BRANCH=main
REMOTE=origin
COMPOSE_DIR="$SOURCE_DIR"           # folder with the compose file (or .env with COMPOSE_FILE)
BACKUP_DIR="$SOURCE_DIR/backup"
KEEP_BACKUPS=10                     # number of update backups to keep
API_SERVICE=api
WEB_SERVICE=web_application
SCHEDULER_SERVICE=scheduler
DATABASE_SERVICE=database
API_IMAGE=vereinfacht-api
WEB_IMAGE=vereinfacht-web
START_TIMEOUT=180                   # seconds until the new version has to answer

# shellcheck source=/dev/null
[ -f "$SOURCE_DIR/.update.env" ] && . "$SOURCE_DIR/.update.env"

UPDATE_ID=""
LOG_FILE=""

log() {
    local line
    line="$(date '+%F %T') $*"
    echo "$line"
    [ -z "$LOG_FILE" ] || echo "$line" 2>/dev/null >>"$LOG_FILE"
}

# </dev/null: "exec -T" would otherwise read the input of this script
compose() { (cd "$COMPOSE_DIR" && docker compose "$@" </dev/null); }

git_source() { git -C "$SOURCE_DIR" "$@" </dev/null; }

agent() { compose exec -T "$API_SERVICE" php artisan app:server-update "$@"; }

# The panel is only informed: a failing report never stops an update.
report() {
    [ -n "$UPDATE_ID" ] || return 0
    agent report "$UPDATE_ID" "$@" >/dev/null 2>&1 || log "Could not report to the admin panel: $*"
}

step() {
    log "$2"
    report --step="$1"
}

fail() {
    log "FAILED: $1"
    [ -n "$LOG_FILE" ] && log "Details: $LOG_FILE"
    report --status=failed --message="$1"
    exit 1
}

installed_commit() { compose exec -T "$API_SERVICE" printenv APP_COMMIT 2>/dev/null | tr -d '\r\n'; }

fetch() { git_source fetch --quiet "$REMOTE" "$BRANCH"; }

check() {
    fetch || { log "git fetch failed"; return 1; }

    git_source log --no-merges --max-count=50 --format='%H%x09%cs%x09%s' "HEAD..$REMOTE/$BRANCH" |
        (cd "$COMPOSE_DIR" && docker compose exec -T "$API_SERVICE" php artisan app:server-update check \
            --branch="$BRANCH" --latest="$(git_source rev-parse "$REMOTE/$BRANCH")")
}

backup() {
    local name="$1" database="$BACKUP_DIR/$1-db.sql.gz" files="$BACKUP_DIR/$1-files.tar.gz"

    # personal data: readable only for the owner
    (umask 077 && : >"$database" && : >"$files") || return 1

    # the variables belong to the database container
    # shellcheck disable=SC2016
    compose exec -T "$DATABASE_SERVICE" sh -c \
        'mariadb-dump --single-transaction -u "$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' \
        2>>"$LOG_FILE" | gzip >"$database" || return 1
    [[ "$(gzip -dc "$database" | tail -n 1)" == *"Dump completed"* ]] || return 1

    compose exec -T "$API_SERVICE" tar -czf - -C /var/www/html/storage/app private public \
        2>>"$LOG_FILE" >"$files" || return 1
    gzip -t "$files" || return 1

    # keep the newest backups; only files with the name pattern of this script
    local suffix
    for suffix in db.sql.gz files.tar.gz log; do
        find "$BACKUP_DIR" -maxdepth 1 -type f -name "update-????????-??????-$suffix" | sort -r |
            tail -n "+$((KEEP_BACKUPS + 1))" | xargs -r rm --
    done
    log "Backup: $BACKUP_DIR/$name-*"
}

build() {
    compose build \
        --build-arg APP_COMMIT="$1" \
        --build-arg APP_COMMIT_DATE="$(git_source show -s --format=%cI "$1")" \
        "$API_SERVICE" "$WEB_SERVICE" >>"$LOG_FILE" 2>&1
}

start() {
    compose up -d --no-build "$DATABASE_SERVICE" "$API_SERVICE" "$SCHEDULER_SERVICE" "$WEB_SERVICE" >>"$LOG_FILE" 2>&1
}

is_healthy() {
    compose exec -T "$API_SERVICE" wget -q -O /dev/null -T 10 http://127.0.0.1/admin/login >/dev/null 2>&1 &&
        compose exec -T "$WEB_SERVICE" wget -q -O /dev/null -T 10 http://127.0.0.1:3000/de/admin/auth/login >/dev/null 2>&1
}

wait_until_healthy() {
    local end=$((SECONDS + START_TIMEOUT))
    until is_healthy; do
        [ "$SECONDS" -lt "$end" ] || return 1
        sleep 3
    done
}

tag_images() {
    docker tag "$API_IMAGE:$1" "$API_IMAGE:$2" && docker tag "$WEB_IMAGE:$1" "$WEB_IMAGE:$2"
}

update() {
    local name old new
    name="update-$(date +%Y%m%d-%H%M%S)"

    LOG_FILE="$BACKUP_DIR/$name-log"
    (umask 077 && mkdir -p "$BACKUP_DIR" && : >"$LOG_FILE") || fail "The backup folder is not writable."

    [ -z "$(git_source status --porcelain --untracked-files=no)" ] ||
        fail "The source code on the server has local changes."
    fetch || fail "The new version could not be fetched."

    old="$(git_source rev-parse HEAD)"
    new="$(git_source rev-parse "$REMOTE/$BRANCH")"
    report --from="$old" --to="$new"

    if [ "$old" = "$new" ] && [ "$(installed_commit)" = "$new" ]; then
        log "Already up to date (${new:0:7})."
        report --status=succeeded --message="Already up to date."
        return 0
    fi
    git_source merge-base --is-ancestor "$old" "$new" ||
        fail "The source code on the server has commits that are not in $BRANCH."

    log "Updating ${old:0:7} -> ${new:0:7}"

    step backup "Making a backup"
    backup "$name" || fail "The backup failed, nothing was changed."

    step build "Building the new version"
    tag_images latest previous || fail "The current images were not found, nothing was changed."
    git_source merge --quiet --ff-only "$new" || fail "The new version could not be checked out."
    if ! build "$new"; then
        tag_images previous latest
        git_source reset --quiet --keep "$old"
        fail "The build failed, the previous version is still running."
    fi

    step restart "Restarting"
    if start && step check "Checking the new version" && wait_until_healthy; then
        report --status=succeeded
        log "Updated to ${new:0:7}."
        check || true
        return 0
    fi

    log "The new version does not answer, going back to ${old:0:7}"
    compose logs --tail 50 "$API_SERVICE" "$WEB_SERVICE" >>"$LOG_FILE" 2>&1
    tag_images previous latest
    git_source reset --quiet --keep "$old"
    if start && wait_until_healthy; then
        fail "The new version did not start, the previous version is running again. Database migrations were not undone."
    fi
    fail "The new version did not start and the previous version does not answer either. Please check the server."
}

main() {
    local mode="${1:-}"

    exec 9>"$SOURCE_DIR/.update.lock"
    if ! flock -n 9; then
        [ "$mode" = "--check" ] && return 0 # an update is running
        log "Another update is running."
        return 1
    fi

    case "$mode" in
        --check)
            check || return 1
            UPDATE_ID="$(agent claim | tr -dc '0-9')"
            [ -n "$UPDATE_ID" ] || return 0
            log "Update $UPDATE_ID was requested in the admin panel"
            update
            ;;
        "")
            UPDATE_ID="$(agent start 2>/dev/null | tr -dc '0-9')" || UPDATE_ID=""
            update
            ;;
        *)
            echo "Usage: $0 [--check]" >&2
            return 2
            ;;
    esac
}

# Bash reads the file while running it, and the update replaces this file:
# everything is in functions, and nothing is read after this line.
main "$@"; exit
