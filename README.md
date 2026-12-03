# FoOlSlide Improved

This is an unofficial continuation of the FoOlSlide reader, focused on maintainability, modern PHP compatibility, and a better admin + reading experience.

Note that this project improved the frontend as well, providing a mobile-friendly version of the reader. The admin panel theme was maninly inspired by the work of [chocolatkey's FoOlSlide2](https://github.com/chocolatkey/FoOlSlide2).

## Main Features
- Reader and admin panel tailored for manga/doujin archives.
- Comic organization with series metadata, categories, tags, teams, and releases.
- Mobile-friendly frontend theme and improved browsing/navigation flows.
- Migration-based schema updates to keep instances consistent over time.
- Docker-first local development flow for fast setup and reproducible environments.

## Tech Overview
- Framework: CodeIgniter-based legacy application (FoOlSlide stack).
- Runtime data under `content/` (comics, tags, cache, logs).
- Docker services:
  - `web` (PHP + Apache)
  - `db` (MySQL)

## Standard Installation (Server)
The PHP runtime must support Argon2id (`defined('PASSWORD_ARGON2ID')`). New passwords use Argon2id, and existing hashes are upgraded after login when the old hash can verify the full password. Accounts can also migrate their hash by changing or resetting their password.

1. Copy project files into your web-accessible directory.
2. Ensure writable directories exist and are writable by the web user:
   - `content/cache`
   - `content/comics`
   - `content/tags`
   - `content/logs`
3. Create a MySQL database and user.
4. Open `/install` in your browser (for example: `https://your-domain/install`).
5. Complete the installer with DB credentials and admin user details.
6. Sign in to the admin area and configure site options.

The installer-generated root `config.php` is environment-specific and intentionally ignored by Git. Keep that file on the server when deploying updates. `assets/config.sample.php` is the installation template; Docker Compose uses the development-only `assets/config.docker.php` instead.

## Run Locally with Docker Compose
To run the full stack locally:

```bash
docker compose up --build
```

Then open:
- `http://localhost:8080/`
- `http://localhost:8080/install` (first-time setup)

Useful lifecycle commands:

```bash
docker compose down
docker compose ps
docker compose logs -f web
```

Notes:
- Named volumes are used for persistent data (`db_data_mysql84`, `content_*`), so data survives normal `docker compose down`.
- Containers can be rebuilt without losing DB/comics data unless volumes are explicitly removed.
- The database is reachable on the Compose network. For local queries, use `docker compose exec db`.

### Upgrade an existing MySQL 5.6 Compose database

Stop the web service to pause writes and export the application database while the old `db` container is still running. Store the dump in a private directory because it contains user data.

```bash
docker compose stop web
umask 077
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF --databases "$MYSQL_DATABASE"' > /path/to/private/foolslide-mysql56.sql
```

Check that the export succeeded and the file is nonempty. Use the updated Compose file to start MySQL 8.4 with a fresh volume, then restore the application database once the server is ready.

```bash
docker compose up -d --no-deps db
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot' < /path/to/private/foolslide-mysql56.sql
docker compose up -d --build web
```

Verify the reader and admin login and keep the original `db_data` volume and dump until you have validated the migration.

## Testing
- Unit tests are under `tests/controllers/` (`*Test.php`).
- Test bootstrap is in `tests/bootstrap.php`.

Run unit tests:

```bash
./scripts/run-tests.sh
```

Run unit tests + Docker Compose E2E smoke checks:

```bash
./scripts/run-tests.sh --with-e2e
```

The test runner tries, in order:
1. host `phpunit`
2. `vendor/bin/phpunit`
3. Docker (`docker compose run --rm web ...`)
