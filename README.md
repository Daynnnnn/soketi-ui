# Soketi UI

Manage Soketi apps, credentials, rate limits and webhooks. Connect the dashboard to the MySQL or PostgreSQL database used by Soketi's SQL app manager.

## Docker Compose

The image builds frontend assets with Node 26 and serves Laravel 13 with PHP 8.5 and Apache. The container runs as `www-data` on port 8000.

For a new installation, create the environment file and generate an application key.

```sh
cp .env.example .env
docker compose build --pull
docker compose run --rm app php artisan key:generate --show
```

Copy the generated `base64:...` value into `APP_KEY` in `.env`. Set `APP_URL` and the database settings (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Use `mysql` with port 3306 or `pgsql` with port 5432. Use a hostname reachable from the container, such as `host.docker.internal` for a database on the Docker Desktop host.

```sh
docker compose run --rm app php artisan migrate --force
docker compose run --rm app php artisan make:user
docker compose up -d --wait
```

Open [http://localhost:8000](http://localhost:8000). Compose binds to loopback, disables debug mode and persists Laravel storage in a named volume. Set `APP_PORT` and adjust `APP_URL` if port 8000 is in use. Recreate the container after changing environment variables.

**Keep the dashboard private.** Registration is enabled at `/register` and every account can see app secrets. Restrict access to trusted administrators before changing `APP_BIND_ADDRESS` or forwarding traffic through a proxy.

For live debugging, set `BROADCAST_CONNECTION=pusher` and configure the `PUSHER_*` values. The browser and PHP must be able to reach Soketi, and Soketi must be able to deliver signed requests to the dashboard's `/webhooks` endpoint.

## Upgrading

Back up the database and keep your existing `.env` and `APP_KEY`. Review any Compose overrides for the new internal port 8000. Migrations run separately from container startup.

```sh
docker compose build --pull
docker compose run --rm app php artisan migrate --force
docker compose run --rm app php artisan view:clear
docker compose up -d --wait
```

Migrations create the `apps` table when absent. For an existing Soketi table, they preserve the rows and add a nullable `name` column if missing. Rolling back the creation migration leaves the shared table in place.

## Local development

Use PHP 8.4.1 or later with the appropriate PDO driver, Composer 2, Node 24 or later (26 recommended) and npm. For a new installation, configure the database in `.env` before migrating.

```sh
cp .env.example .env
composer install
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan make:user
php artisan serve
```

Use `npm run dev` in another terminal for frontend development. When updating an existing checkout, keep your environment file and key, run `composer install`, clear compiled views with `php artisan view:clear`, then run `npm ci`, `npm run build` and `php artisan migrate`.

## Verification

Build the frontend before running the feature tests. PHPUnit uses in-memory SQLite.

```sh
composer validate --strict
composer audit
npm audit
npm run build
npm test
vendor/bin/phpunit
```

## Screenshots
<img width="846" alt="Screenshot 2023-12-31 at 12 55 11" src="https://github.com/Daynnnnn/soketi-ui/assets/25618897/502afea9-de7c-4916-881b-5c635e55cd0f">
<img width="938" alt="Screenshot 2023-12-31 at 12 55 24" src="https://github.com/Daynnnnn/soketi-ui/assets/25618897/f075815f-1d54-4929-829d-bc22de37b486">
<img width="836" alt="Screenshot 2023-12-31 at 12 58 40" src="https://github.com/Daynnnnn/soketi-ui/assets/25618897/4c7eb64b-8b7f-4aab-a0c4-a959d07d6d19">
