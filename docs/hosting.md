# Hosting vereinfacht on a server

This guide sets up vereinfacht on your own server with Docker: the web frontend for the club management and the application forms, the API with the admin panel, a database, and a reverse proxy that gets the HTTPS certificates automatically.

For local development use `./setup.sh` instead (see the [README](../README.md#installation)).

## Overview

```
                 ┌──────────────────────── server ─────────────────────────┐
 browser ──443──▶│ caddy ──▶ web_application (Next.js)  ── club management │
                 │   │            │ server side requests                   │
                 │   └──────▶ api (Laravel + Filament)  ── admin panel      │
                 │                │            ▲                           │
                 │            database      scheduler (schedule:work)       │
                 └─────────────────────────────────────────────────────────┘
```

| service           | what it does                                                                                  |
| ----------------- | --------------------------------------------------------------------------------------------- |
| `caddy`           | the only service reachable from outside (ports 80/443), HTTPS via Let's Encrypt for both domains |
| `web_application` | Next.js frontend: club management (`/de/admin/...`) and the public application forms          |
| `api`             | Laravel JSON:API and the Filament admin panel for super admins, runs the migrations on start   |
| `scheduler`       | runs the scheduled tasks every minute (`app/Console/Kernel.php`)                               |
| `database`        | MariaDB, not reachable from outside                                                            |

Everything is configured in one `.env` file next to `docker-compose.prod.yml`.

## Requirements

- A Linux server with [Docker](https://docs.docker.com/engine/install/) and Docker Compose v2. 2 CPU cores, 4 GB RAM and 20 GB disk are enough for a few clubs; building the images needs most of the memory.
- Two domains (or subdomains) with DNS records (`A`, and `AAAA` for IPv6) pointing to the server, for example
  - `verein.example.org` – web frontend
  - `api.verein.example.org` – API and admin panel
- Ports 80 and 443 open in the firewall (Caddy needs port 80 for the certificate challenge).
- An SMTP account for sending mails (applications, welcome mails, password reset), for example from your mail provider.

## First installation

1. **Get the code**

    ```sh
    git clone https://github.com/TacAM-DEV/vereinfacht.git
    cd vereinfacht
    ```

2. **Create the `.env` file**

    ```sh
    cp .env.production.example .env
    ```

    Fill in the domains, the SMTP account and the secrets. Create the random values with:

    ```sh
    echo "base64:$(openssl rand -base64 32)"   # APP_KEY – never change it afterwards
    openssl rand -hex 32                       # DB_PASSWORD
    openssl rand -base64 32                    # NEXTAUTH_SECRET
    openssl rand -hex 32                       # PUBLIC_API_KEY
    ```

    `PUBLIC_API_KEY` restricts the public endpoints of the membership application form (`/api/v1/public/...`) to the web frontend; without it anyone can call them. The web frontend needs no API token.

    `.env` sets `COMPOSE_FILE=docker-compose.prod.yml`, so all `docker compose` commands below use the production setup without `-f`. Keep `.env` private (`chmod 600 .env`), it is not part of git.

3. **Build and start**

    ```sh
    docker compose up -d --build
    docker compose logs -f api      # wait for "ready to handle connections", then Ctrl+C
    ```

    The first build takes several minutes. On start the API runs the database migrations.

4. **Create the super admin and the first club**

    ```sh
    docker compose exec api php artisan app:install
    ```

    The command asks for the super admin (name, email, password with at least 12 characters) and the first club (title, email, address). It also adds the chart of tax accounts (SKR 03). The super admin is global (admin panel and every club) and also club admin of the first club, so they can log in to the club management too.

5. **Log in**

    - Admin panel: `https://api.verein.example.org` with the super admin. Here you create more clubs and the users of a club (send a user with the role *club admin* the welcome mail from the users list), and the support buttons on the dashboard of the club management (*Dashboard links*: e.g. your support email or phone number).
    - Club management: `https://verein.example.org` with a club admin user.
    - Application form of a club: `https://verein.example.org/de/<club-slug>/apply`

## Updating

```sh
scripts/update.sh
```

The script makes a backup of the database and the uploaded files (`backup/update-*`, the newest 10 are kept), fetches the latest version of `main`, builds the images, restarts the app and checks that it answers. If the build fails, the running app is not touched. If the new version does not start, the previous images are started again.

> **Migrations are not undone:** the API runs new database migrations on start. Going back to the previous images keeps the changed database. Restoring the backup is up to you, because everything entered since then is lost.

The app is briefly unavailable during the restart. The first update with the script also makes the installed version visible in the admin panel.

### Updates from the admin panel

![Server update page: installed and latest version, the list of changes and the button to update](images/server-update.webp)

Super admins find the page *Server update* in the admin panel. It shows the installed version and what is new. To also allow updates from there, run the script every few minutes on the server, as the user who owns the project folder and may use Docker (`crontab -e`):

```
*/5 * * * * /path/to/vereinfacht/scripts/update.sh --check >> /path/to/vereinfacht/backup/update-cron.log 2>&1
```

Create the folder `backup` once with `mkdir -p backup`. Without the cron job the page only shows the installed version.

The admin panel only stores the request. It has no access to Docker or the server, and it cannot choose what gets installed: the script always installs the configured branch. Keep in mind that every super admin can then start an update, and that everyone who can push to this branch can change what runs on your server.

### Settings

Create `.update.env` in the project folder to change the defaults at the top of `scripts/update.sh`, for example if you use your own compose file:

```sh
COMPOSE_DIR=/srv/websites          # folder of your compose file
BACKUP_DIR=/srv/backups/vereinfacht
API_SERVICE=vereinfacht-api
WEB_SERVICE=vereinfacht-web
SCHEDULER_SERVICE=vereinfacht-scheduler
DATABASE_SERVICE=vereinfacht-db
```

The script only builds and restarts these four services.

## Backups

Back up the database and the uploaded files (receipts, statements, logos). Example for a nightly cron job in the project folder:

```sh
# database
docker compose exec -T database sh -c 'mariadb-dump -u verein -p"$MARIADB_PASSWORD" verein' | gzip > backup/db-$(date +%F).sql.gz

# uploaded files (volumes api-storage-private and api-storage-public)
docker compose exec -T api tar -czf - -C /var/www/html/storage/app private public > backup/files-$(date +%F).tar.gz
```

Copy the backups to another place (another server or a storage provider) and test a restore from time to time. Keep `.env` in a password manager: without `APP_KEY` and `DB_PASSWORD` a backup is hard to use.

Restore the database:

```sh
gunzip -c backup/db-2026-01-01.sql.gz | docker compose exec -T database sh -c 'mariadb -u verein -p"$MARIADB_PASSWORD" verein'
```

## Maintenance

| task                                    | command                                                          |
| --------------------------------------- | ---------------------------------------------------------------- |
| show logs                               | `docker compose logs -f api web_application caddy`               |
| Laravel log                             | `docker compose exec api tail -n 100 storage/logs/laravel-$(date +%F).log` |
| new `PUBLIC_API_KEY`                    | put the new value into `.env` and run `docker compose up -d api scheduler web_application` |
| stop / start                            | `docker compose down` / `docker compose up -d` (the data stays in the volumes) |
| shell in the API container              | `docker compose exec api bash`                                   |

## Notes

- **Mails are sent synchronously** (`QUEUE_CONNECTION=sync`). If the SMTP server is slow, saving an application takes longer.
- **Changing a value in `.env`:** run `docker compose up -d`, Compose recreates the containers whose settings changed. The API caches its configuration on start.
- **`DB_PASSWORD`** is used when the database volume is created the first time. Changing it later in `.env` does not change it in the database.
- **Other ports:** `HTTP_PORT` and `HTTPS_PORT` in `.env` change the ports Caddy listens on. Let's Encrypt needs 80 and 443, so only change them if another proxy in front of Caddy handles TLS – or replace the `caddy` service with your own reverse proxy (forward the web domain to `web_application:3000` and the API domain to `api:80`).
- **Testing the setup locally:** set `WEB_HOST=web.localhost` and `API_HOST=api.localhost`. Caddy then uses its own local certificates (the browser warns once per domain), and mails can be caught with a [Mailpit](https://mailpit.axllent.org/) container on the same network (`MAIL_HOST=mailpit`, `MAIL_PORT=1025`).
