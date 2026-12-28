# Deployment Guide

Two paths: **Docker Compose** (local/dev, fully scripted by this repo) and a
**classic LEMP install** (production - manual, using the configs bundled in `docker/`
as the reference).

---

## 1. Local development with Docker Compose

### Prerequisites

- Docker Engine + Docker Compose v2 (`docker compose`, not `docker-compose`)
- Ports 8080/8443/8081/3306 free (change them in `.env`)

### Steps

```bash
cp .env.example .env          # all DOCKER_* knobs: versions, ports, db credentials
docker compose up -d --build  # builds php-fpm image, starts the full stack
```

| Service          | URL / port        | Notes                                        |
|------------------|-------------------|----------------------------------------------|
| Application      | `http://localhost:8080` | nginx -> PHP-FPM, front controller only |
| Application TLS  | `https://localhost:8443` | port is mapped; no certs in repo      |
| phpMyAdmin       | `http://localhost:8081` | connects to the MySQL container        |
| MySQL            | `localhost:3306`  | credentials from `.env`                      |

Do not edit `docker-compose.yml` - put overrides into `docker-compose.override.yml`
(an example with `userns_mode: keep-id` is already tracked in the repo).

### Useful commands

```bash
docker compose logs -f my-nginx my-application
docker compose exec my-application php index.php cli/migrate latest   # apply schema
docker compose exec my-application php index.php cli/migrate generate <name>
docker compose down                # app files stay in the working tree
docker compose down -v && rm -rf docker/mysql/data   # full reset incl. database
```

Notes:

- The repo ships **demo migrations** in `application/migrations/` - one timestamped
  migration per table (`settings`, `users`, `acl_permissions`, `acl_user_access`,
  `acl_user_permissions`, `login_attempt`), each seeding **example demo data**
  (12 settings rows, users `admin@example.com` / `Admin!2026`, `editor@example.com` /
  `Editor!2026`, disabled `blocked@example.com` / `Blocked!2026`, ACL grants). Treat them
  as a starting point: replace the seed rows with your own migrations for real projects.
- The CLI migration runner requires `$config['migration_enabled'] = TRUE` in
  `application/config/migration.php` (CI3 keeps it off by default); switch it on in
  the environment folder or flip it per release.
- `docker/mysql/scripts/` is empty by design - drop `.sql`/`.sh` files there to have
  MySQL import them automatically on first start (`/docker-entrypoint-initdb.d`).
- `my-nginx` waits for the MySQL **healthcheck** before starting.
- Tests: `composer install && composer test` - offline PHPUnit **example** unit
  tests (no DB/server needed); the framework itself is
  bundled in `system/`, so Composer is unnecessary in production.

### Alternative: VS Code Dev Container

Open the repo in a Dev Container (`.devcontainer/`): Debian trixie with PHP, Composer,
Node, Xdebug. `postCreateCommand` runs `composer install`; Xdebug step-debugging
(port 9003) and PSR-12 format-on-save are preconfigured. The devcontainer is the IDE
environment - run the web stack with Docker Compose as above.

---

## 2. Production deployment (LEMP)

The containerized stack is for development; production is a plain nginx + PHP-FPM +
MySQL host. The `docker/nginx/default.conf.template` and `docker/nginx/snippets/`
are the reference configuration - they already implement the important rules.

### 2.1 Server requirements

- nginx 1.20+ (or Apache with an equivalent vhost)
- PHP-FPM >= 8.2 with `gd`, `mysqli`; `imagick` optional (floor per
  [php.net/supported-versions](https://www.php.net/supported-versions.php))
- MySQL/MariaDB
- SSH access + a git deploy user

### 2.2 Application

```bash
git clone git@github.com:privatecore/ci3-legacy.git /var/www/<domain>
cd /var/www/<domain>
```

Writable for the web user (`www-data`):

- `application/logs/`
- `application/cache/`
- `application/sessions/` - **only if** you point `sess_save_path` there; the stock
  `config/config.php` keeps it `NULL`, in which case CI3 falls back to the
  `session.save_path` value from php.ini (container default works out of the box)

### 2.3 Environment configuration

CodeIgniter loads `application/config/<ENVIRONMENT>/` files on top of the base config;
these folders are gitignored - keep them on the server (or manage via config management).

Create `application/config/production/`:

- `config.php` - `$config['base_url'] = 'https://<domain>/'`,
  `$config['encryption_key'] = '<random secret>'` (empty in the committed config; `base_url`
  itself holds the `'<url>'` placeholder there),
  keep `display_errors` off (the front controller already does this for `production`).
- `database.php` - real DSN/hostname/user/password; never the `.env.example` defaults.

The active environment is selected by the `CI_ENV` server variable, which the nginx
template passes to PHP-FPM as `fastcgi_param CI_ENV` - keep the same wiring.

### 2.4 nginx vhost

Adapt `docker/nginx/default.conf.template` + `snippets/` (security, gzip, client,
iframe) to a real vhost:

- `root /var/www/<domain>;`
- **Only `/index.php` reaches PHP-FPM**; every other `\.php$` must stay `return 444;`
  (this is what protects `application/` and `system/` PHP files from execution/serving)
- `fastcgi_param CI_ENV production;`
- `snippets/security.conf` denies: dotfiles (incl. `.env`), backup/config/source
  extensions (`*.bak`, `*.sql`, `*.ini`, `*.log`, `*.tpl`, ...), `config.php`,
  `database.php`, `settings.php`, and its listed internal directories (`cache`, `cron`,
  `includes`, `language`, `lib`, `store`, `vendor`). It does **not** deny
  `application/`/`system/` by name, so non-PHP files under them would be served -
  add `location ~ ^/(application|system)/ { deny all; }` when hardening the vhost.
- Add a real TLS certificate (Let's Encrypt/certbot) and a 443 server block - the
  repo maps an SSL port but ships no certificates.
- Optionally enable the `force_ssl` hook (`application/config/hooks.php`) for
  HTTPS-only redirects at the application level.

### 2.5 Database & migrations

```bash
php index.php cli/migrate latest        # run as the deploy user, once per release
```

On a fresh database this applies the bundled **demo migrations** (schema + seeded
demo rows) - replace the seeded accounts/settings with production data before or
right after going live. `Cli_Controller` rejects non-CLI requests, so migration
endpoints are not web-reachable.

### 2.6 Assets

```bash
npm install
npm run build        # minifies css + js in every theme (or: npm run css / npm run js)
```

`gulpfile.js` minifies in place across all shipped themes
(`themes/*/assets/css/**/*.css` and `themes/*/assets/js/**/*.js`), skipping
`*.min.*` and `themes/adminlte2/assets/bower_components/**`. The gulp packages
are already listed in `package.json` `devDependencies`.

### 2.7 PHP settings

`docker/php/custom.ini` is the dev baseline (`memory_limit = 32M`,
`post_max_size`/`upload_max_filesize = 10M`) - raise these on production to match
your upload traffic and PHP-level limits.

---

## 3. Manual smoke checklist

The offline PHPUnit **example** suite (`composer test` - sample unit tests for the
custom application code, not a complete test suite) covers
pure helpers, the ACL resolution logic, the `MY_Model` attribute layer, the password
layer and language-key integrity. Runtime flows that need a booted app + DB must be
verified on the docker stack:

1. Fresh `application/config/development/` + `docker compose up` - app boots, `admin` redirects
   anonymous users to `admin/auth/login`.
2. Login: success; wrong password rejected; after `login_max_attempts` within `login_max_time`
   the throttle message appears (values live in `config/core.php`).
3. Users CRUD: add / edit without changing the password / delete (deleting one's own account is
   refused); editing a record keeps email-uniqueness valid for itself; changing one's own password
   logs the session out, editing only the name does not. (`clone` exists only in the generic
   `Admin_Controller` scaffolding and is not wired into the `User` controller.)
4. Settings: save modified values -> success; re-saving the identical form -> still success;
   serialized array values round-trip through `Setting_model::decode_value()`.
5. List views: `?limit=999999&offset=-5&sort=password&dir=bogus` falls back to whitelisted
   defaults with a clean 200 (`page_sorts`/`page_dirs`/`page_limits` + `offset` min 0 in
   `MY_Controller::get_defaults()`); the limit dropdown only offers `$page_limits`.
6. CSRF: **not active as shipped** - `config/config.php` keeps `csrf_protection = FALSE`
   and `csrf_exclude_uris = array()`; the environment folders are gitignored. Once you
   enable it in `application/config/<ENVIRONMENT>/config.php`: POST without a valid
   token -> 403, and add any ajax endpoints to `csrf_exclude_uris` yourself.
7. Unknown URL renders the themed 404 page (`404_override` -> `errors/error_404`). Admin: Dashboard and
   Auth are open to any logged-in user (`$acl_key = ''`). **Known limitation**:
   `Settings` and `User` controllers do not declare an explicit `$acl_key` (NULL), the
   `is_allowed()` gate treats NULL as denied and renders the themed 403 for everyone -
   including users seeded with the matching permissions. Until the controllers set
   `admin_settings`/`admin_user` keys (or the docblock-described directory+class key
   generation is implemented), the positive ACL path cannot be smoke-tested.

## 4. Release checklist

- [ ] `CI_ENV=production` is actually set (check `phpinfo()`/profile bar or a log line)
- [ ] `encryption_key` set; DB credentials are environment-specific
- [ ] `.env`, `application/config/production|development/`, logs/cache/sessions not
      reachable over HTTP
- [ ] Only `index.php` executable by PHP-FPM (test: request `/application/config/config.php` -> 404/444)
      and no non-PHP file under `application/`/`system/` servable (the stock snippet does not
      deny those directories by name - see 2.4)
- [ ] Migrations applied to the target version (`cli/migrate info`)
- [ ] Demo seed data handled: replace/remove the migration-seeded users, settings
      and ACL rows (`admin@example.com` etc.)
- [ ] TLS valid, HTTP->HTTPS redirect in place
- [ ] phpMyAdmin is **dev-only** - not exposed in production
- [ ] Default passwords from `.env.example` rotated (MySQL root/user)
- [ ] Backups: MySQL dump + `application/logs` rotation

## 5. Updates & rollback

```bash
cd /var/www/<domain>
git fetch && git checkout <release-tag-or-sha>
php index.php cli/migrate version <n>   # migrations are reversible (up/down)
```

Config folders in `.gitignore` survive checkouts; no build step is required for PHP.
