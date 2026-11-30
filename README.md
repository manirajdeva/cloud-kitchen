# NDS Saru’s Kitchen — Cloud Kitchen & Fresh Seafood Store

Core PHP 8.1+ e-commerce site for fresh seafood, homemade pickles, cooking ingredients and ready-to-cook products. MySQL, Bootstrap 5, Razorpay (test → live) and Cash on Delivery. No framework.

> All prices, PIN codes, slots, coupons and reviews are **demo placeholders**. Replace them in Admin → Settings / Products before launch.

See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) for the design, database relationships and payment / inventory / security workflows, and [`docs/PHASES.md`](docs/PHASES.md) for build progress and per-phase test steps.

## Quick start (XAMPP / local)

1. **Requirements:** PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `curl`; MySQL 8 or MariaDB 10.6+; Apache with `mod_rewrite`.
2. Copy the project to `C:\xampp\htdocs\cloud-kitchen` (or `/opt/lampp/htdocs/cloud-kitchen`).
3. Import the database: phpMyAdmin → Import → `database/database.sql` (creates `cloud_kitchen`), or
   `mysql -u root -p < database/database.sql`
4. `cp .env.example .env` and set `APP_URL` (e.g. `http://localhost/cloud-kitchen/public`), DB credentials and `APP_KEY`
   (`php -r "echo bin2hex(random_bytes(32));"`).
5. Optional: `composer install` (Razorpay SDK + PHPMailer). The app also runs without `vendor/` using its built-in autoloader.
6. Create the first admin (password typed hidden, never stored in code):
   `php bin/create-admin.php`
7. Open `APP_URL` for the store and `APP_URL/admin` for the admin panel.

Without Apache you can use PHP's built-in server:
`php -S localhost:8000 -t public public/dev-router.php` (set `APP_URL=http://localhost:8000`).

## Project layout

```
app/            Core (router, DB, session, CSRF, views), Controllers, Services, Middleware, Helpers
bin/            CLI scripts (create-admin, scheduled jobs)
config/         app, database, payment, mail — values come from .env
database/       database.sql (schema + demo seed)
docs/           architecture, phases, testing, deployment
public/         web root: index.php, .htaccess, assets, uploads (no PHP execution)
resources/views layouts, partials, pages, admin
routes/web.php  all URLs
storage/        logs, sessions, cache — never web-accessible
```

Full deployment, Razorpay live-mode switch, HTTPS and the testing checklist are documented in `docs/` (completed in Phase 7).
