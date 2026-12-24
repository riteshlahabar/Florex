# Local Setup

Verified on this machine: PHP 8.3.31, Composer 2.10.1, Node 24.16.0, npm 11.13.0.
Laravel 13.45. `vendor/` and `node_modules/` are both installed.

Phase 0 is complete - steps 1 to 3 have already been run on this machine. They are kept
here for a fresh clone.

## 1. Laravel Boost

Per [D11](../00-overview/decisions.md):

```
composer require laravel/boost --dev
php artisan boost:install
```

Installed with `--guidelines --mcp`. Agent skills were not installed; nothing needs them.
This wrote `.mcp.json` (the `laravel-boost` MCP server, no credentials in it) and a
`.cursor/` directory, which `.gitignore` already excludes.

**`boost:install` appends to `CLAUDE.md`.** Its guidelines sit below the "Note on Laravel
Boost" heading; the FLOREX rules above that heading win wherever the two differ. Re-merge
if it is ever run again - do not let it clobber the project rules. The original bootstrap
stub is preserved at `_boost-bootstrap-original.md`.

## 2. MySQL

Create the database, then set `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=florex
DB_USERNAME=root
DB_PASSWORD=
DB_TIMEZONE=+05:30
```

```sql
CREATE DATABASE florex CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Running here on MariaDB 10.4.32 (XAMPP), client at `C:\xampp\mysql\bin\mysql`.

`DB_TIMEZONE` must match `APP_TIMEZONE`; see
[D13](../00-overview/decisions.md). `php artisan db:show` fails on XAMPP because
`performance_schema` is off - that is the tool, not the connection.

The skeleton shipped `DB_CONNECTION=sqlite` with a `database/database.sqlite` file. Both
are gone.

## 3. Dependencies and assets

```
npm install
npm run build
```

Vite has two entry points - the storefront bundle (FLOREX stylesheet) and the admin bundle
(Cuba SCSS plus Bootstrap). They stay separate.

## 4. Migrate and seed

```
php artisan migrate
php artisan db:seed
```

Seeding loads the prototype copy, images, categories, products and variants, so the
storefront renders identical to `FLOREX.zip` on a fresh install. See
[D6](../00-overview/decisions.md).

## 4a. First admin account

There is no admin sign-up screen. Create the first one from the console (the password is
asked with hidden input, minimum 8 characters):

```
php artisan florex:admin:create you@example.com --name="Your Name" --role=super_admin
```

Then sign in at `/admin/login`. Roles: `super_admin`, `manager`, `operations`,
`content_editor`.

## 4b. Customer sign-in on a machine with no mail server

Nothing to configure: `MAIL_MAILER=log` in `.env` and the seeded `mail.mailer = log`
setting write the whole email - sign-in code included - to `storage/logs/laravel.log`.

```
tail -f storage/logs/laravel.log
```

`/login` takes any valid email address, `/login/verify` takes the code from that log, and
the API's `POST /auth/otp/send` and `POST /auth/otp/verify` behave identically. No SMTP
server, no third-party project and no real inbox is needed to walk the whole flow, and
there is no local-only bypass code anywhere - what you exercise locally is what runs in
production.

To send real email instead, fill in **Settings > Mail** in the admin panel and press
**Send a test email**. See [mail.md](../06-integrations/mail.md).

## 5. Integration credentials

Not needed to boot, but needed for the matching feature:

```
FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json
FIREBASE_PROJECT_ID=
FCM_SERVER_KEY=
RAZORPAY_ENABLED=false
RAZORPAY_BYPASS=false
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
SMS_DRIVER=log
```

To place orders without Razorpay keys set `RAZORPAY_BYPASS=true`: test payments, no money (D23).

Firebase is for **FCM push only** - sign-in does not use it (D4). The mail credentials are
deliberately absent from this list: they live in the `settings` table and are edited in
the panel (D18); the `MAIL_*` keys in `.env` are only the fallback.

`SMS_DRIVER=log` writes messages to `laravel.log`.

## 6. Run

```
php artisan serve
npm run dev
php artisan queue:work
php artisan schedule:work
```

The last two are **not optional** even locally - notifications queue, and the delivery
reminder is scheduled. See [queues-scheduler.md](queues-scheduler.md).

## Timezone check

`config/app.php` must read `Asia/Kolkata` and the `mysql` connection must set
`+05:30`. A wrong timezone shifts customer delivery dates by a day, which is a silent and
expensive bug. Verify both:

```
php artisan about --only=environment
php artisan test tests/Unit/Support
```

Calendar maths goes through `App\Support\Dates`, not bare `now()`. Money goes through
`App\Support\Money` and `MoneyCast`, never a float.
