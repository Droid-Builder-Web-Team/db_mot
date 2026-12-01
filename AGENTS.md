# AGENTS.md — DroidBuilders Portal (`db_mot`)

Laravel 10 web portal for DroidBuilders clubs (MOT checks, PLI cover notes, droids, events, achievements, parts runs, ballots/nominations, Droid Hunter API).

## Stack
- **Backend:** PHP 8.3 (CI target; `composer.json` allows `^8.0`), Laravel 10, MySQL/MariaDB.
- **Frontend:** Blade templates (`resources/views/`), Bootstrap 4.6, CoreUI 3.2, Vue 3, jQuery, Yajra DataTables, Laravel Mix 6 (`webpack.mix.js`).
- **Auth & Access:** Laravel Fortify (2FA), Sanctum, Socialite, SAML IdP (`codegreencreative/laravel-samlidp`), `spatie/laravel-permission` (`role`, `permission`, `role_or_permission` middleware).

## Repository Map
- `app/*.php` — Core Eloquent models live at the `app/` root (`User`, `Droid`, `MOT`, `Club`, `Event`, `Achievement`, `Location`, `Setting`, `PartsRunAd`, etc.).
- `app/Models/` — Newer domain models (`Asset`, `Auction`, `Ballot`, `Candidate`, `Nomination`, `Vote`, `VoterLog`, `Ware`, `Assistance/*`).
- `app/Http/Controllers/` — Member/public controllers; subdirectories for `Admin/`, `Auth/`, and `Api/V1/` (Droid Hunter API).
- `app/DataTables/` — Yajra DataTables classes (`Users`, `Droids`, `Events`, `Clubs`, `Locations`, `Achievements`, `Contact`, `PartsRun`).
- `app/Console/Kernel.php` — Scheduled jobs (`cron:checkmot`, `cron:checkpli`, `cron:event*`, `stats:gather`, `backup:*`).
- `app/helpers.php` — Global helper functions (autoloaded via `composer.json`).
- `routes/web.php` & `routes/api.php` — `RouteServiceProvider` sets `$namespace = 'App\Http\Controllers'`, so string controller references (`'Controller@method'`) are used throughout.
- `resources/views/pdfs/` — Printable PDF Blade templates (`motinfo.blade.php`, `mottest.blade.php`); also `user/cover.blade.php` and `droid/info.blade.php`.
- `config/features.php` — Feature flags (`FEATURE_*` env vars, all default `false`: `partrun`, `database`, `assistance`, `marketplace`, `auction`, `friendica`, `partsruntags`, `userevents`, `assets`, `nominations`, `ballots`).

## Key Gotchas & Conventions
- **PDF generation — NEVER `use PDF;`:** Both `barryvdh/laravel-dompdf` and `barryvdh/laravel-snappy` register the `PDF` alias via auto-discovery, and `laravel-snappy` overwrites it. Snappy points at a legacy OpenSSL 1.0 `h4cc/wkhtmltopdf-amd64` binary that fails on HTTPS assets (`QSslSocket` errors). Always import `Barryvdh\DomPDF\Facade\Pdf` explicitly, use inline CSS (no external CDN `<link>`s), and prefer Base-14 fonts (`Helvetica, Arial, sans-serif`) to keep PDFs small and avoid font-cache permission issues.
- **DataTables PDF config:** `config/datatables-buttons.php` still defaults `'pdf_generator' => 'snappy'` (`'excel'` uses `maatwebsite/excel` + `dompdf`).
- **Forms:** Migrated to `spatie/laravel-html` (do not reintroduce `laravelcollective/html`).
- **Web middleware stack (`app/Http/Kernel.php`):** `web` automatically runs `RedirectCrawlers`, `UserActive`, `Localization`, and `CheckCodeOfConduct`; routes may also apply `verified` and `gdpr.terms`.
- **Flash messages:** `php-flasher/flasher-laravel` (Toastr).
- **Dynamic settings:** Stored in the `settings` table via `App\Setting` (e.g., PLI cover note details).
- **Storage paths:** Member/droid images are served from `storage/app/members/` and `storage/app/droids/` (note `droid/info.blade.php` uses relative `../storage/app/...` paths resolved from `public/`).
- **Caching caveats:** Do NOT run `php artisan route:cache` (Closure routes exist in `routes/web.php` and `routes/api.php`) or `php artisan config:cache` (`ScanController.php` and `Droid.php` read `env('TAG_SECRET')` directly outside `config/`).

## CI/CD & Commands
- **GitHub Workflows:**
  - `.github/workflows/ci.yml` — Runs on PRs to `main` (and reusable via `workflow_call`): `lint` (`composer validate`, `php -l`, PSR-2 `phpcs`), `test` (PHPUnit on in-memory SQLite), and `frontend` (`npm ci && npm run prod`).
  - `.github/workflows/deploy.yml` — Runs on push/merge to `main` (or manual dispatch): runs `ci.yml`, then SSH deploys to the `production` environment (`git reset --hard origin/main`, `composer install --no-dev`, `artisan migrate --force`, `optimize:clear`, `view:cache`, `queue:restart`). Required `production` secrets: `DEPLOY_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH` (optional: `DEPLOY_PORT`, `DEPLOY_KNOWN_HOSTS`).
- **Lint:**
  ```bash
  phpcs -n --standard=psr2 --ignore=vendor,storage,public,docs,bootstrap,node_modules,resources,database,test,config,server.php .
  ```
- **PHP syntax check:** `find app routes config database tests -type f -name '*.php' -print0 | xargs -0 -n1 -P4 php -l > /dev/null`
- **Tests:** `vendor/bin/phpunit` (`phpunit.xml` uses in-memory SQLite; requires `APP_KEY` in `.env` or env var).
- **Frontend build:** `npm run dev` / `npm run prod` (compiles `resources/js/app.js` and `resources/sass/*.scss` via Laravel Mix into `public/`).
- **Cache clear after deploy:** `php artisan optimize:clear && php artisan view:cache`
