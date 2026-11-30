# Build phases

## Phase 1 — Structure, database, configuration, routing, layouts ✅

**Files**
- `composer.json`, `.env.example`, `.gitignore`, `.htaccess` (root fallback), `LICENSE`, `README.md`
- `config/app.php`, `config/database.php`, `config/payment.php`, `config/mail.php`
- `app/bootstrap.php`, `app/Helpers/functions.php`
- `app/Core/` — `Env`, `Config`, `Database`, `Router`, `Request`, `Response`, `View`, `Session`, `Csrf`, `Validator`, `Logger`, `HttpException`
- `app/Middleware/` — `CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `AdminMiddleware` (role ladder), `NoCacheMiddleware`
- `app/Services/` — `Settings`, `Auth`, `AdminAuth`, `LoginThrottle`, `Audit`
- `app/Controllers/` — `Controller`, `HomeController` (interim), `PageController`, `Admin/AuthController`, `Admin/DashboardController`
- `routes/web.php`
- `database/database.sql` — 27 tables (23 required + `newsletter_subscribers`, `password_resets`, `login_attempts`, `admin_audit_log`), demo seed: 12 categories, 16 products, 26 variants, stock, PIN codes, slots, coupons, sample reviews, settings
- `resources/views/layouts/{app,admin}.php`, `partials/{header,footer,flash,brand,mobile-bar}.php`, `pages/{home,policy}.php`, `errors/{403,404,405,419,429,500}.php`, `admin/{login,dashboard}.php`
- `public/index.php`, `public/dev-router.php`, `public/.htaccess`, `public/uploads/.htaccess`, `public/robots.txt`
- `public/assets/css/{app,admin}.css`, `public/assets/js/{app,admin}.js`, vendored Bootstrap 5.3.3, SVG product illustrations, favicon
- `bin/create-admin.php`, `storage/.htaccess`

**Working now**
- Front controller + clean URLs, sub-folder installs (XAMPP), HEAD support, 404/405/419 handling
- Env-based config, secure sessions (strict mode, HttpOnly, SameSite, idle timeout), CSRF on every POST, security headers + CSP
- Production-safe error handling: logged with secrets redacted, no stack traces unless `APP_DEBUG=true` locally
- Storefront layout: sticky header, search, cart badge, mobile bottom bar, footer with configurable contact/policy/social/FSSAI
- Policy and About pages driven by settings (draft text clearly flagged)
- Admin sign-in with throttling + audit log, role-aware sidebar, dashboard stats (orders, sales from verified payments & collected COD, COD outstanding, low stock, bestsellers)

**How to test**
1. Import `database/database.sql`; configure `.env`.
2. `php -S localhost:8000 -t public public/dev-router.php`
3. Visit `/` — four categories load from MySQL. Visit `/refund-policy` — draft notice shows.
4. Visit `/nope` → styled 404. Visit `/admin` → redirected to `/admin/login`.
5. `php bin/create-admin.php`, sign in at `/admin/login` → dashboard shows low-stock items (e.g. Mutton Pickle at 0).
6. Wrong password 5× → "Too many failed attempts".
7. Submit a form with the `_token` removed (DevTools) → 419 page.
8. Request `/.env`, `/dev-router.php`, `/uploads/x.php` → not served.

## Phase 2 — Home, shop, categories, product page, search ✅

**Files**
- `app/Services/Catalog.php` — listing/search/filter/sort/pagination, product detail, related, reviews
- `app/Controllers/{ShopController,DeliveryController,NewsletterController}.php`; `HomeController` now loads catalogue sections
- `resources/views/shop/{index,product}.php`, `partials/{product-card,pagination}.php`, full `pages/home.php`
- Routes: `/shop`, `/category/{slug}`, `/product/{slug}`, `POST /pincode-check`, `POST /newsletter`
- CSS/JS additions in `public/assets/{css/app.css,js/app.js}`

**Notes**
- Product-page JSON-LD omits offers for demo products and ratings for sample reviews.
- Filtered/searched listings are `noindex`. Sample reviews are always labelled.
- "Add to cart" / "Buy now" post to `/cart/add`, which arrives in Phase 3.

**How to test**
1. `/shop` shows 16 products over 2 pages; sort, type, price and "in stock only" filters work; `/shop?q=prawn` returns 3.
2. `/category/fresh-seafood` includes child categories; `/category/fish` shows a breadcrumb back to its parent.
3. `/product/fresh-prawns` — pick a variant, price and quantity max update; `/product/mutton-pickle` is sold out and disabled.
4. Home: PIN check `560001` (serviceable, COD), `560066` (no COD), `110001` (not serviceable); newsletter signup.

## Phase 3 — Cart ✅ (accounts, addresses and checkout still to do)

- `app/Services/CartService.php` (guest/user carts, merge on login, stock-checked add/update, variant switch), `app/Services/Pricing.php` (paise maths, coupons, delivery fee, minimum order, tax, COD fee)
- `CartController`, `resources/views/cart/{index,summary}.php`; routes `/cart`, `/cart/{add,update,remove,coupon,coupon/remove}`
- Product cards add to cart via AJAX (toast + badge); everything also works without JS.
- Test: add Fresh Prawns, try more than stock, apply `WELCOME10`, switch weight in the cart, remove item.
