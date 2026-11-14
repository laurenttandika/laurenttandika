# UWAKA Safari Morogoro

*Safari ya Uinjilishaji kwa Njia ya Uimbaji* — **Tumsifu Yesu Kristo (TYK)**

A small, mobile-first registration and contribution tracking system for the UWAKA choir's evangelization trip to Morogoro, Tanzania. The interface is in Kiswahili; amounts are whole Tanzanian Shillings (TZS).

## Features

| Area | What it does |
| --- | --- |
| Public (`/`, `/michango`) | Landing page; public contribution list showing **only participants who consented**, with search, statuses (Bado / Sehemu / Amekamilisha) and aggregated statistics. |
| Participants (`/jisajili`) | Shared registration password (no accounts). Register name, phone, and one side of an ID (JPG/PNG/PDF ≤ 10 MB). Receive a reference (e.g. `UWK-7K3QHD`) and a private edit link. |
| Self-editing (`/usajili/hariri/{token}`) | Edit name, phone, ID and public-display consent. Requires the edit link **and** the shared password. |
| Administrators (`/admin`) | Individual accounts. Dashboard, participant search/filter, ID preview, manual payment recording, reversal and correction with an audit trail, edit-link regeneration, Excel/CSV/PDF exports, settings, administrator management and activity logs. |

### Roles

* **Msimamizi (admin)** — view and edit participants, view IDs, record/reverse/correct payments, regenerate edit links, export reports, view activity logs.
* **Msimamizi Mkuu (superadmin)** — everything above, plus settings (contribution amount, registration open/closed, participant password, privacy notice, retention deadline), replacing ID documents and managing administrators.

## Technology

* Laravel 13 · PHP 8.3+ · SQLite
* Blade, Tailwind CSS 4, Alpine.js, Lucide icons (the `lucide` npm package, tree-shaken — no PHP dependency)
* `maatwebsite/excel` **^4.0** (requires `illuminate/support ^12 || ^13`) — the 4.x line is the release built for Laravel 12/13 and PhpSpreadsheet 5
* `barryvdh/laravel-dompdf` **^3.1** (declares `illuminate/support ^13.0`)

No Livewire, React, Vue, Inertia or separate API.

## Key design decisions

* **Money** is stored as unsigned integers (TZS). Payment status is never stored; it is always calculated from the participant's obligation (`contributions.required_amount`) and **valid** (non-reversed) payments. Overpayments are shown as *Ziada (credit)*, never as a negative balance.
* **Payments are append-only.** Reversal sets `reversed_at/by/reason`; a correction reverses the original and records a linked replacement (`replaces_payment_id`) in one transaction. Each payment form carries a UUID that acts as an idempotency key, so double submissions are ignored.
* **Edit links** are 64-character random tokens; only their SHA-256 hash is stored. Issuing a new link revokes all previous links. Links expire after `UWAKA_EDIT_LINK_DAYS` (default 180).
* **Participant password** is stored as a bcrypt hash in `settings`. Participant sessions carry a fingerprint of that hash, so changing the password signs out every participant immediately.
* **ID documents** live on the private `identity_documents` disk (`storage/app/private/identity-documents`) with random filenames. They are validated by actual content (sniffed MIME type, image decoding, PDF signature) and are only served through an authenticated admin route with `no-store` and `nosniff` headers. Viewing one is logged.
* **Public statistics** include non-consenting participants only when at least `UWAKA_PUBLIC_STATS_MIN_HIDDEN` (default 3) of them exist; otherwise statistics cover the listed participants only, so a hidden person's payment cannot be deduced by subtraction.
* **Phone OTP is not implemented.** There is no SMS provider; `config/uwaka.php` has a disabled placeholder for a future integration.
* Mass ID (ZIP) export is deliberately **not** implemented.

## Local development

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install && npm run build      # or: npm run dev

php artisan uwaka:create-admin     # first administrator (superadmin)
php artisan uwaka:participant-password

php artisan serve
```

Optional fictional demo data (refuses to run in production):

```bash
php artisan db:seed   # admin: msimamizi@example.test / Password123
```

Run the tests:

```bash
php artisan test
```

## Deployment (Linux VPS, Nginx or Apache + PHP-FPM)

Requirements: PHP 8.3+ with `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`, `dom`, `intl`; Composer; Node 20+ (build step only).

### 1. Install

```bash
cd /var/www
git clone <repository> uwaka && cd uwaka
composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://uwaka.example.org
LOG_LEVEL=warning
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/uwaka/database/database.sqlite
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
```

### 2. Database and first administrator

```bash
touch database/database.sqlite
php artisan migrate --force
php artisan uwaka:create-admin           # prompts for name, email and a hidden password
php artisan uwaka:participant-password   # or set it later in Mipangilio
```

No production password is hard-coded anywhere. Never run `db:seed` in production.

### 3. Permissions

The web server user (e.g. `www-data`) must write to `storage/`, `bootstrap/cache/` and the **directory** that contains the SQLite file (SQLite creates journal files next to it):

```bash
sudo chown -R www-data:www-data storage bootstrap/cache database
sudo find storage bootstrap/cache database -type d -exec chmod 750 {} \;
sudo find storage bootstrap/cache database -type f -exec chmod 640 {} \;
```

Only `public/` may be the web root. Do **not** run `php artisan storage:link` for ID documents — they must never be publicly reachable.

### 4. Production caches

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Re-run these (or `php artisan optimize`) after every deploy.

### 5. Scheduler (data retention)

```cron
* * * * * cd /var/www/uwaka && php artisan schedule:run >> /dev/null 2>&1
```

Daily at 02:00 this runs `uwaka:purge-expired-documents`, which permanently deletes every ID document once the **retention deadline** set in *Mipangilio* has passed. Participant and payment records are kept. Run it manually with `php artisan uwaka:purge-expired-documents`.

### 6. Web server

**Nginx**

```nginx
server {
    listen 443 ssl http2;
    server_name uwaka.example.org;
    root /var/www/uwaka/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/uwaka.example.org/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/uwaka.example.org/privkey.pem;

    client_max_body_size 12M;   # IDs are limited to 10 MB

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) { deny all; }
}

server {
    listen 80;
    server_name uwaka.example.org;
    return 301 https://$host$request_uri;
}
```

**Apache**: point `DocumentRoot` to `/var/www/uwaka/public`, enable `mod_rewrite`, and set `AllowOverride All` so `public/.htaccess` is used.

Also set `upload_max_filesize = 12M` and `post_max_size = 14M` in PHP-FPM's `php.ini`.

### 7. HTTPS

Obtain a free certificate with Certbot (`sudo certbot --nginx -d uwaka.example.org`). In production the app forces `https` URLs, sends HSTS on secure requests, and (with `SESSION_SECURE_COOKIE=true`) only sends the session cookie over HTTPS. If the app sits behind a load balancer or proxy, configure trusted proxies in `bootstrap/app.php` (`$middleware->trustProxies(at: '...')`).

## Backup and restore

Everything lives in two places: the SQLite file and the private ID folder. Keep backups encrypted and off the server — they contain personal data.

```bash
# Backup (safe while the app is running)
mkdir -p /var/backups/uwaka
sqlite3 /var/www/uwaka/database/database.sqlite ".backup '/var/backups/uwaka/db-$(date +%F).sqlite'"
tar -czf /var/backups/uwaka/ids-$(date +%F).tar.gz -C /var/www/uwaka/storage/app/private identity-documents
```

```bash
# Restore
php artisan down
cp /var/backups/uwaka/db-YYYY-MM-DD.sqlite /var/www/uwaka/database/database.sqlite
tar -xzf /var/backups/uwaka/ids-YYYY-MM-DD.tar.gz -C /var/www/uwaka/storage/app/private
sudo chown -R www-data:www-data /var/www/uwaka/database /var/www/uwaka/storage
php artisan up
```

Delete backups that contain ID documents once the retention deadline has passed.

## Deployment checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated and kept secret
- [ ] HTTPS working, `SESSION_SECURE_COOKIE=true`, HTTP redirects to HTTPS
- [ ] Web root is `public/` only; `storage:link` **not** used for IDs
- [ ] SQLite file outside `public/`, owned by the web user, directory writable
- [ ] `php artisan migrate --force` run
- [ ] First superadmin created with `uwaka:create-admin`
- [ ] Participant password set and shared only with choir members
- [ ] Contribution amount, trip date, privacy notice and retention deadline reviewed in *Mipangilio*
- [ ] Cron entry for `schedule:run` installed
- [ ] `config:cache`, `route:cache`, `view:cache` run
- [ ] Upload limits (`client_max_body_size`, `upload_max_filesize`, `post_max_size`) ≥ 10 MB
- [ ] Backups scheduled and a restore tested
- [ ] `.env`, database files and `storage/app/private` are **not** committed to Git

## Useful commands

| Command | Purpose |
| --- | --- |
| `php artisan uwaka:create-admin [--role=admin]` | Create an administrator (password prompted, hidden) |
| `php artisan uwaka:participant-password` | Set/replace the shared participant password |
| `php artisan uwaka:purge-expired-documents` | Delete ID documents after the retention deadline |
| `php artisan test` | Run the automated test suite |
