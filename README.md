# UWAKA — Matukio na Michango

**Tumsifu Yesu Kristo (TYK)**

A small, mobile-first system for UWAKA events and contributions: trips like *Safari ya Morogoro*, voluntary collections like *Twende Zetu Visiga*, and pledge drives (harambee). The interface is in Kiswahili; amounts are whole Tanzanian Shillings (TZS).

## How it is organised

* **Matukio (events)** — each event has its own contribution type, settings, password, participants, payments and expenses.
* **Wanachama (members)** — a person is stored once and reused across events. Members **log in with their phone number** (never shown publicly); they can add an email and change their password in their profile.
* **Washiriki (participants)** — a member's place in one event, with what they are expected to pay.
* **Matumizi (expenses)** — money spent per event; the public page can show *Imepokelewa − Matumizi = Iliyobaki*.

### Contribution types

| Type | Expected amount | Shows |
| --- | --- | --- |
| **Kiasi Maalum** (fixed) | Same for everyone, e.g. TZS 40,000 | Salio and Bado / Sehemu / Amekamilisha |
| **Ahadi** (pledge) | Each person's own pledge | Salio and Bado / Sehemu / Amekamilisha |
| **Hiari** (voluntary) | None | Amount given, optional overall *Lengo* (target) |

### Per-event options

Published or hidden · show contributor list · show expenses · **members join themselves** (from their account) · ID required · registration open · members may edit · ID retention date · optional privacy notice.

### Member accounts

* Login: phone number + password at `/ingia`. Anyone new can create an account at `/fungua-akaunti` with their own password.
* Members added by an administrator start with their **first name in capitals** as the password (e.g. `MARIA`) and **must change it** on first login before anything else.
* Administrators can **reset** a member's password back to the first name in capitals (*Wanachama → member → Rudisha Nenosiri*); this signs the member out everywhere and forces a new password at the next login.
* Logged in, members see their events, payments and balances, join open events (uploading an ID when required), choose whether their name is public, and update their profile.
* Administrators log in separately with their email at `/admin/login`.

Events without self-registration are run entirely by administrators with **quick entry**: pick a member (or type a new name and phone number) and record their first contribution in one step.

### Roles

* **Msimamizi (admin)** — add contributors, record/reverse/correct payments and expenses, view IDs, edit members and reset their passwords, export reports, view activity logs.
* **Msimamizi Mkuu (superadmin)** — everything above, plus creating events and changing their settings, replacing ID documents, global settings and managing administrators.

## Technology

* Laravel 13 · PHP 8.3+ · SQLite
* Blade, Tailwind CSS 4, Alpine.js, Lucide icons (the `lucide` npm package, tree-shaken — no PHP dependency)
* `maatwebsite/excel` **^4.0** (requires `illuminate/support ^12 || ^13`) — the 4.x line is the release built for Laravel 12/13 and PhpSpreadsheet 5
* `barryvdh/laravel-dompdf` **^3.1** (declares `illuminate/support ^13.0`)

No Livewire, React, Vue, Inertia or separate API.

## Key design decisions

* **Money** is stored as unsigned integers (TZS). Payment status is never stored; it is always calculated from the participant's obligation (`contributions.required_amount`) and **valid** (non-reversed) payments. Overpayments are shown as *Ziada (credit)*, never as a negative balance.
* **Payments are append-only.** Reversal sets `reversed_at/by/reason`; a correction reverses the original and records a linked replacement (`replaces_payment_id`) in one transaction. Each payment form carries a UUID that acts as an idempotency key, so double submissions are ignored.
* **Member and administrator logins are separate guards.** Member logins are rate limited per phone number and IP. Sessions end automatically when a member's password changes or is reset.
* **Default passwords are a known risk:** first names appear on public lists, so until a member logs in for the first time anyone who knows their phone number and first name could take over the account. Ask members to log in and change their password soon after they are added.
* **Expenses** follow the same append-only rule as payments: reversed with a reason, never deleted. Quick entry and expense forms carry a UUID so double submissions are ignored.
* **ID documents** belong to one event's participant and live on the private `identity_documents` disk (`storage/app/private/identity-documents`) with random filenames. They are validated by actual content (sniffed MIME type, image decoding, PDF signature) and are only served through an authenticated admin route with `no-store` and `nosniff` headers. Viewing one is logged.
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

php artisan serve
```

Then sign in at `/admin` and create an event (*Tukio Jipya*).

Optional fictional demo data with three events (refuses to run in production):

```bash
php artisan db:seed   # admin: msimamizi@example.test / Password123 · member: 0712345678 / Maria2026!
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

Daily at 02:00 this runs `uwaka:purge-expired-documents`, which permanently deletes an event's ID documents once that event's **retention date** has passed. Participant, payment and expense records are kept. Run it manually with `php artisan uwaka:purge-expired-documents`.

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
- [ ] Members told to log in and change their default password promptly
- [ ] Each event's contribution type, amount, visibility options and retention date reviewed
- [ ] Cron entry for `schedule:run` installed
- [ ] `config:cache`, `route:cache`, `view:cache` run
- [ ] Upload limits (`client_max_body_size`, `upload_max_filesize`, `post_max_size`) ≥ 10 MB
- [ ] Backups scheduled and a restore tested
- [ ] `.env`, database files and `storage/app/private` are **not** committed to Git

## Useful commands

| Command | Purpose |
| --- | --- |
| `php artisan uwaka:create-admin [--role=admin]` | Create an administrator (password prompted, hidden) |
| `php artisan uwaka:purge-expired-documents` | Delete ID documents of events past their retention date |
| `php artisan test` | Run the automated test suite |
