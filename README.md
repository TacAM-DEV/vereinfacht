<img src="https://vereinfacht.digital/assets/github-header-1752496154.png" alt="vereinfacht repository header graphic">

# vereinfacht

**vereinfacht** is an open‑source, web‑based club management software, designed to digitize core organizational tasks for nonprofit and volunteer-based associations. It replaces paper forms and manual processes with flexible, multilingual online membership applications, customizable to each club's branding, structure, and member‑type needs. It includes an descriptive management interface and is built on an open source tools and dependencies, supporting smooth integration and self‑hosting at no cost.

This project still being actively developed and is in an early-adoption phase. It is is also [available as Software as a service](https://vereinfacht.digital/).

| Memberships | Statements |
| --- | --- |
| ![Memberships: a table with holder, type, start, monthly fee and status](docs/images/memberships.webp) | ![Statements: accounts with their balance and a table of statements with type, date and status](docs/images/statements.webp) |

<sub>The management interface in dark mode with example data.</sub>

## Table of Contents

1. [Structure](#structure)
2. [Installation](#installation) (hosting on a server: [`docs/hosting.md`](docs/hosting.md))
3. [Development](#swagger-api-docs)
4. [Development -> API](#api)
5. [Development -> API -> Swagger API docs](#swagger-api-docs)
6. [Development -> Web frontend](#web-frontend)
7. [Development -> Testing](#testing)
8. [License](#license)
9. [Contributing](#contributing)

## Structure

Inside this repository exist two applications required to run your own vereinfacht instance:
The Laravel API backend (`/api/`) and the Next.js web frontend (`/web_application/`).

### Core technologies

- Docker
- Laravel (API backend)
- JSON:API & Open API spec
- MariaDB
- Filament (admin panel)
- Next.js
- OpenAPI TypeScript
- Zod (schema validation)
- Tailwind CSS
- shadcn/ui component library
- Cypress (End-to-End testing)

## Installation

Requirements: [Docker](https://docs.docker.com/get-docker/) with Docker Compose v2.

```sh
git clone https://github.com/TacAM-DEV/vereinfacht.git
cd vereinfacht
./setup.sh
```

The script builds and starts the containers, installs the dependencies, sets up the env files, migrates and seeds the database and creates the API token for the e2e tests. Running it again resets the database and creates a new token.

Without an option it asks which setup you want. You can also pass it directly:

| command                   | what you get                                                                 |
| ------------------------- | ---------------------------------------------------------------------------- |
| `./setup.sh --development` | everything needed for development, frontend via `npm run dev` on port 3000 |
| `./setup.sh --production`  | additionally the production build of the frontend on http://localhost:3003 |

> [!NOTE]
> Both modes are meant for local use only. The database is seeded with fake data and default passwords, this is not a server deployment. To run vereinfacht on a server, see [Hosting on a server](docs/hosting.md).

Afterwards start the frontend dev server:

```sh
docker compose exec tooling bash -c "cd web_application && npm run dev"
```

| what            | url                   | login                                       |
| --------------- | --------------------- | ------------------------------------------- |
| Club management | http://localhost:3000 | `club-admin-1@example.org` / `password`     |
| Admin panel     | http://localhost:3001 | `hello@vereinfacht.digital` / `password`    |
| API docs        | http://localhost:3002 |                                             |
| Mails (Mailpit) | http://localhost:3004 | every mail the API sends lands here         |

The manual steps below describe what the script does, in case you want to run them yourself.

## Development

### Development domains

| service                                | url                   |
| -------------------------------------- | --------------------- |
| web_application (tooling: npm run dev) | http://localhost:3000 |
| web_application (docker build)         | http://localhost:3003 |
| mailpit (all mails sent locally)       | http://localhost:3004 |
| api                                    | http://localhost:3001 |
| swagger docs                           | http://localhost:3002 |

### API

The backend is a Laravel application using the [JSON:API](https://jsonapi.org/) specification. In order to adhere to the JSON:API specs, we use the package `laravel-json-api/laravel` as well as the package testing package `laravel-json-api/testing`. Refer to [the Laravel JSON:API docs](https://laraveljsonapi.io/4.x/) for more information.

#### Setup

First start the docker environment with `docker compose up -d`.
Then go into the tooling container:

```sh
docker compose exec tooling bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seeder=FakeDatabaseSeeder
php artisan filament:assets
npm ci
npm run build
```

The seeded user `hello@vereinfacht.digital` is a super admin. Super admins are global and not bound to a club: they are marked by the `users.is_super_admin` flag (not by a role) and can access the admin panel and every club. The flag can only be set in the admin panel (users > "Super admin") or directly in the database, never via the API.

The web application does **not** need an API token: the public membership application uses the `/api/v1/public/...` endpoints.

These public endpoints are open by default. To restrict them, set the same random value as `PUBLIC_API_KEY` in the API's `.env` and in `/web_application/.env.local` (e.g. `openssl rand -hex 32`). The web application then sends it as the `X-Public-Api-Key` header. Clubs that build their own application forms or tools can still use these endpoints for their own club with their API token (a club token or a token of one of the club's users) instead of the key. Submissions with a filled `honeypot` field are accepted with `202` but silently discarded.

Only the end-to-end tests need an API token of a super admin user. `./setup.sh` creates it; to create one by hand:

```sh
php artisan dev:token
```

Copy the printed token into `/e2e/cypress.env.json` as `{"apiBearerToken": "<token>"}`. If for any reason this token should change, remember to change it there as well.

You may now visit the login for the admin panel at [http://localhost:3001](http://localhost:3001) and use the seeded credentials for the super admin user:

```
Email: hello@vereinfacht.digital
Password: password
```

#### Dashboard links

The support buttons on the dashboard of the club management (e.g. Signal chat, support phone and e-mail) are the same for all clubs and are managed in the admin panel under **Dashboard links**: title and text in German and English, target (`https://…`, `mailto:…` or `tel:…`), icon and order. The fake database seeder creates example links.

They replace the former environment variables `SIGNAL_INVITE_URL`, `SUPPORT_PHONE_NUMBER` and `SUPPORT_EMAIL_ADDRESS` of the web frontend. To take over existing values once, run (every option is optional):

```sh
php artisan dashboard-links:import --signal="<SIGNAL_INVITE_URL>" --phone="<SUPPORT_PHONE_NUMBER>" --email="<SUPPORT_EMAIL_ADDRESS>"
```

#### Swagger API docs

The Swagger API docs are available at the API URL via the path `/docs`. For local development this is [http://localhost:3002](http://localhost:3002).
Production API docs are available at [https://api.vereinfacht.digital/docs](https://api.vereinfacht.digital/docs).

The local API docs automatically use the API definition file stored in [`/api/public`](api/public/v1_openapi.json).

A new version of this file may be created with `php artisan jsonapi:openapi:generate v1` (requires the `FakeDatabaseSeeder` to be ran).

> [!NOTE]
> This process is **not** automated, because the generator package being used does not support all the specs / features the API needs.

The newly generated file can be found in `/api/storage/public`. For the time being you'll then have to manually copy over new additions to the previously mentioned and tracked file in [`/api/public`](api/public/v1_openapi.json). Remember to afterwards bump the version (`openapi.info.version`) of the specs accordingly:

```diff
{
    "openapi": "3.0.2",
    "info": {
        "title": "vereinfacht.digital JSON:API",
        "description": "JSON:API implementation for vereinfacht.digital",
-       "version": "0.0.1"
+       "version": "0.0.2"
    },
    ...
}
```

### Web frontend

#### Setup

If not already started, please start your docker environment with `docker compose up -d`.

Go into the tooling container:

```sh
docker compose exec tooling bash
cd web_application
cp .env.local.example .env.local
npm ci
```

No API token is required for the web application.

> [!WARNING]
> When running on production you should generate a new NextAuth secret (follow these steps: https://next-auth.js.org/configuration/options#secret).

Start the dev server while within the tooling container and inside `/web_application/`:

```sh
npm run dev
```

You may now visit the login for the club management at [http://localhost:3000](http://localhost:3000) and use the seeded credentials for the test user. For example:

```
Email: club-admin-1@example.org
Password: password
```

#### Dark theme

The web frontend has a dark theme; users can switch between light, dark and system (default: follows the setting of the device) in the top bar and on the login page (stored in the browser via [`next-themes`](https://github.com/pacocoursey/next-themes)). The Filament admin panel has its own theme switcher in the user menu and also follows the device by default.

The dark theme does not use `dark:` variants. Instead, `src/globals.css` remaps the colour variables under `.dark` (light surface colours become dark, dark text colours become light). When building components:

- Use the existing colour classes (`bg-white`, `text-slate-900`, semantic tokens such as `text-textPrimary`) – they adapt automatically.
- For white text or icons on coloured backgrounds (buttons, membership cards, badges), use `text-white-solid`, which stays white in both themes.
- Shadow utilities inline their colours at build time, so new shadows need a dark override at the end of `globals.css`.

### Testing

#### Backend

Running the backend PHPUnit tests:

```sh
docker compose exec tooling bash
cd api
php artisan test
```

#### End-to-End (web frontend)

We're using Cypress for End-to-End testing the web frontend areas of this project. Running tests successfully requires a database seeded with the `FakeDatabaseSeeder.php` and the API token in `e2e/cypress.env.json` – `./setup.sh` does both.

> [!WARNING]
> After running the Cypress End-to-End test suite, the database state is neither reset nor does it run with a separate testing database. This is different from the behavior of the PHPUnit tests in the `api` project. Keep that in mind when running the tests on your local copy of the application.

In order to use the component testing feature of Cypress, we would need to integrate Cypress into our Next.js application as an dependency. But then we're losing the option to test other parts of the mono repo in the future (i. e. a docs project or API pages). That's why Cypress was installed as a seperate project at the moment.

#### While developing

To run the tests, you'll first need to run a development process of the web_application app from the tooling container and make sure, the project is reachable under http://localhost:3000. Afterwards start the `e2e` container and run the tests headlessly:

```sh
# --no-deps: do not recreate the tooling container (it runs the dev server)
docker compose up -d --build --no-deps e2e
docker compose exec e2e npm run test

# a single spec
docker compose exec e2e npm run test -- --spec cypress/e2e/club-admin/login.cy.ts
```

Notes:

- The tests run in Electron (Cypress' default browser). With `--browser chrome`, Cypress 16.2 crashes when switching to the second spec file ("* is not a valid URL").
- `cy.visit()` waits until the page is hydrated (`data-hydrated` on `<html>`, set by `HydrationMarker`), so clicks are not lost on the dev server.
- `cy.login()` logs in via the NextAuth API and caches the session for the whole run: the API allows only 5 logins per minute.

#### Using the Cypress GUI

If you have node installed globally on the host machine, you can use the Cypress GUI while writing, debugging and running your tests (**highly recommended**). First, you have to follow these steps from your host machine:

```sh
cd /e2e
npm install
npx cypress install
```

After successfully installing Cypress as described above, you can run `npm run open` within the `/e2e` folder. You may also have to setup the host of the api on your machine in order to allow the Cypress GUI to make api requests.

In order to use the GUI within the docker container, additional steps are required and this project isn't setup for that now. More about this: https://www.cypress.io/blog/2019/05/02/run-cypress-with-a-single-docker-command/

#### Testing a frontend build

You can also test the current frontend build by changing the `baseUrl` value via the config flag to `http://web_application:3000` (see `./e2e/package.json`).

## License

Distributed under the MIT license. See [`LICENSE`](LICENSE) for more information.

## Contributing

Contributions are welcome and will be credited. See [`CONTRIBUTING.md`](CONTRIBUTING.md) for how issues are claimed, worked on and verified – it is written for LLM agents and humans alike.

[vereinfacht](https://github.com/vereinfacht) is actively being developed by [visuellverstehen](https://github.com/visuellverstehen) – in part on behalf of the municipality of [Süderbrarup](https://www.amt-suederbrarup.de/).
