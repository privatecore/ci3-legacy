# CodeIgniter 3 - Legacy Modernization Base

![CI](https://github.com/privatecore/ci3-legacy/actions/workflows/ci.yml/badge.svg)

A hardened, fully containerized application foundation built on **CodeIgniter 3.1.13**:
PHP >= 8.2 (8.4 in containers), an ActiveRecord-style model layer, ACL, a theming engine and
CRUD-ready admin scaffolding. The application layer extends CI3 without core hacks; the bundled
`system/` carries only a minimal, inline-commented patch set for PHP >= 8.2 compatibility.

> Deployment, local quickstart, a production guide and known limitations: see [DEPLOYMENT.md](DEPLOYMENT.md).

## Highlights

### Architecture
- **Core extensions, not core hacks** - `MY_Controller`, `MY_Model`, `MY_Router`,
  `MY_Loader`, `MY_Hooks`, `MY_Input`, `MY_Lang`, `MY_Log`, `MY_Security` live in
  `application/core` and extend CI3 cleanly via its own loading mechanism.
- **Controller layering** - `Admin`, `Public`, `Ajax`, `Cli` and `File` base controllers
  split application areas; CLI endpoints are guarded by an `is_cli()` check.
- **Multi-segment routing targets** - `MY_Router` decomposes directory/class/method style
  targets for `default_controller`, on top of CI3's native sub-directory controllers
  (`404_override` targets stay stock-routed).
- **Hooks as middleware** - `trim_post` (pre-system input cleanup) and `compress_html`
  (output minification) are wired in; `force_ssl` and UTM-tracking hooks ship as ready-to-enable examples.

### Data layer
- **`MY_Model`** - a fluent, ActiveRecord-style API over CI3 Query Builder: CRUD with
  attribute protection, filters/likes, ordering, limits, soft-delete scopes
  (`with_deleted()` / `only_deleted()`) and before/after event triggers.
- **Versioned migrations** - `MY_Migration` + a CLI controller to list, generate,
  apply, roll back or restart schema versions:
  `php index.php cli/migrate generate|latest|current|version|restart`.
  The repo ships a **demo schema** - one migration per table (`settings`, `users`,
  `acl_permissions`, `acl_user_access`, `acl_user_permissions`, `login_attempt`)
  seeded with **example demo data** so a fresh stack boots end-to-end.
- **Settings stored in DB** - `Setting_model` exposes application options with
  hardened (safe) deserialization.

### Auth & security
- **`password_hash()` / `password_verify()`** with transparent migration from a legacy
  `sha512(password.salt)` scheme and automatic rehash when cost parameters change.
- **`Acl` library + `Acl_model`** - permission-key resolution helpers; `Admin_Controller`
  gates on the controller's declared `$acl_key`. **Status note**: `Settings`/`User`
  currently omit the declaration, so their gated path is blocked until keys are added
  (tracked in DEPLOYMENT.md, section 3).
- **Hardened XSS filtering** in `MY_Security` (incl. closure of a prefixed-attribute
  filter bypass), escaped output helpers, strict input validation via `MY_Form_validation`
  custom rules + reCAPTCHA.
- **Edge-level protection** - nginx config sends *only* the front controller to PHP-FPM
  (`\.php$` requests return 444) and denies dotfiles, backups and config paths.

### Application scaffolding
- **Admin CRUD built in** - `Admin_Controller` implements index / add / edit / clone /
  delete flows, request filters, per-user saved table defaults and upload callbacks,
  so a new admin module is mostly configuration.
- **Triggers & validation rules** - per-controller callback and validation
  definitions (`application/triggers`, `application/validation_rules`) instead of
  copy-pasted boilerplate.
- **Theme engine** (`Theme` library) - separate `public` and admin themes
  (AdminLTE2 bundled), fluent view/template API, per-theme `init.php`/`functions.php`,
  decomposed `_partials` includes.
- **Batteries included** - `Cart`, `Curl`, `Format`, `Recaptcha`, `MY_Upload`,
  `MY_Pagination` (links/sorting/per-page HTML), `MY_Email`, `MY_Image_lib`,
  `MY_Profiler`; language files in English.

### Developer experience
- **Docker Compose stack** - PHP-FPM 8.4 (pool user remapped to host UID/GID, `gd`/`mysqli`/`imagick`),
  MySQL with healthcheck gating nginx startup, nginx with env-substituted templates,
  phpMyAdmin.
- **VS Code Dev Container** - Debian-based image with PHP, Composer, Node, Xdebug
  (step debugging preconfigured) and PSR-12 format-on-save.
- **Offline unit test suite (examples)** - PHPUnit 9, no DB/network needed: behavior of
  the custom helpers, the `Acl` resolution methods, the `MY_Model` attribute layer, the
  `User_model` password layer, language-key integrity and the patched `system/` classes -
  the latter includes a full framework boot executed as a child-process smoke.
  These are **example** unit tests - a pattern demonstration, not a complete suite.
- **Gulp asset pipeline** - `gulp css|js` minifies theme assets with cssnano/terser.

## Requirements

- PHP **>= 8.2** with `gd`, `mysqli` (version floor enforced by `composer.json`; the
  version is the lowest currently maintained per [php.net/supported-versions](https://www.php.net/supported-versions.php);
  container and Dev Container default: **8.4** - the extensions are installed in the
  containers and CI but not declared in `composer.json`)
- MySQL/MariaDB
- Docker + Docker Compose v2 (recommended, zero-config)
- Optional: VS Code + Dev Containers extension, Node.js for asset minification

## Quick start

```bash
cp .env.example .env        # adjust ports/passwords if needed
docker compose up -d --build
```

- Application: <http://localhost:8080>
- phpMyAdmin: <http://localhost:8081>
- Migrations (demo schema + demo rows):
  `docker compose exec my-application php index.php cli/migrate latest`
  -> login `admin@example.com` / `Admin!2026` (seeded for demonstration - replace it;
  `editor@example.com` / `Editor!2026` and disabled `blocked@example.com` / `Blocked!2026`
  are seeded too)
- Tests (offline examples): `composer install && composer test`

## Project structure

```
application/
├── config/            # framework + app config; per-environment overrides live in gitignored subfolders
├── controllers/       # public/ - admin/ - cli/ + shared Errors
├── core/              # MY_* extensions and base controllers
├── helpers/           # MY_* helpers, core/upload helpers
├── hooks/             # trim_post, compress_html, ssl, utm
├── language/          # english (core/admin/public/user/settings)
├── libraries/         # Acl, Theme, Cart, Curl, Pagination, Recaptcha, ...
├── migrations/        # demo schema migrations, one per table, with seeded demo rows
├── models/            # User - Acl - Setting
├── triggers/          # controller callbacks (events)
├── validation_rules/  # per-controller validation definitions
└── views/             # error views only - everything else is rendered by themes
docker/                # php-fpm - nginx (templates + snippets) - mysql
tests/                 # example offline unit tests (PHPUnit 9, no DB required)
themes/                # adminlte2 (admin) - public (site): templates, _partials, assets
```

## Roadmap

- [ ] Expand the test suite - `tests/unit/` currently holds **example** offline unit
      tests; DB-backed and HTTP-level coverage still to come.
- [x] CI pipeline - `.github/workflows/ci.yml` runs a matrix across PHP 8.1/8.2/8.3/8.4
      (lint all sources + the offline suite; 8.1 is a non-blocking boundary run).
- [ ] Extend CI with static analysis (e.g. phpstan/psalm).

## License

MIT - see [license.txt](license.txt). CodeIgniter itself is © the EllisLab Dev Team
and the British Columbia Institute of Technology.
