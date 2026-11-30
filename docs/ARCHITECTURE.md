# Architecture — Cloud Kitchen & Fresh Seafood Store

Core PHP 8.1+ · MySQL 8 / MariaDB 10.6+ · Bootstrap 5 · Razorpay · Apache (XAMPP-compatible)

## 1. Request lifecycle

```
Browser ──► Apache ──► public/.htaccess (rewrite) ──► public/index.php (front controller)
                                                        │
                                   app/bootstrap.php ───┤  env → config → error handler → secure session → headers
                                                        │
                                   routes/web.php ──────┤  Router matches METHOD + path (/product/{slug})
                                                        │
                                   Middleware chain ────┤  csrf → auth / guest / admin(role) → nocache
                                                        │
                                   Controller ──────────┤  thin: validate input, call Services
                                                        │
                                   Services / Models ───┤  business rules, PDO prepared statements, transactions
                                                        │
                                   View ────────────────┘  resources/views/*.php inside a layout, every value escaped with e()
```

Only `public/` is web-exposed. Source, config, `.env`, logs, database dumps and the CLI live outside the document root.

## 2. Folder structure

```
cloud-kitchen/
├── app/
│   ├── bootstrap.php          # loads env, config, autoload, session, error handling
│   ├── Core/                  # tiny framework: Router, Request, Response, View, Database, Session, Csrf, Env, Config, Logger, Validator
│   ├── Controllers/           # customer controllers
│   │   └── Admin/             # admin controllers (all behind AdminMiddleware)
│   ├── Models/                # table gateways (Product, Variant, Order, ...)
│   ├── Services/              # CartService, CheckoutService, OrderService, InventoryService,
│   │                          # PaymentService (Razorpay), CouponService, DeliveryService, Notification/*
│   ├── Middleware/            # CsrfMiddleware, AuthMiddleware, GuestMiddleware, AdminMiddleware, NoCacheMiddleware
│   └── Helpers/functions.php  # e(), url(), asset(), money(), csrf_field(), old(), setting() ...
├── bin/                       # CLI: create-admin.php, expire-unpaid-orders.php
├── config/                    # app.php, database.php, payment.php, mail.php (read from .env)
├── database/database.sql      # schema + demo seed
├── docs/                      # this file, testing checklist, deployment notes
├── public/                    # DOCUMENT ROOT
│   ├── index.php  .htaccess  robots.txt
│   ├── assets/{css,js,images}
│   └── uploads/products/      # images only; PHP execution disabled by .htaccess
├── resources/views/           # layouts/, partials/, pages/, shop/, account/, admin/, errors/, emails/
├── routes/web.php
├── storage/{logs,cache,sessions}  # never web-accessible
├── tests/
├── .env.example  .gitignore  composer.json  README.md  LICENSE
└── .htaccess                  # fallback for hosts where docroot can't point at public/
```

Admin lives at `/admin/*` through the same front controller (instead of a separate `admin/` web folder) so it shares one hardened bootstrap and every admin route is forced through `AdminMiddleware`.

## 3. Database relationships

```
categories ─┬─< categories (parent_id, subcategories)
            └─< products ─┬─< product_images
                          ├─< product_reviews >── users
                          └─< product_variants ──1:1── inventory
                                     │                     └─< inventory_movements >── admin_users
                                     ├─< cart_items >── carts ── users | guest session token
                                     └─< order_items (snapshot: name, variant, sku, unit_price, qty)
users ─┬─< user_addresses
       └─< orders ─┬─< order_items
                   ├─< order_status_history
                   ├─< payments ──(provider_order_id / provider_payment_id UNIQUE)
                   ├── delivery_slots, coupons (FK, plus snapshot of code/label)
                   └─< coupon_redemptions >── coupons
payment_webhook_events (event_id UNIQUE) — idempotency ledger for Razorpay webhooks
serviceable_pincodes, site_settings, contact_messages, newsletter_subscribers
password_resets, login_attempts, admin_audit_log — security / audit support
```

Key rules
- **Prices live on `product_variants`**, never on the order form. Every product has ≥ 1 variant (e.g. "1 kg · Whole", "500 g · Cleaned", "250 g jar").
- **Money is `DECIMAL(10,2)`** everywhere; PHP does arithmetic in integer paise to avoid float drift.
- **Order items are immutable snapshots** — editing or deleting a product never changes historic orders (`product_id`/`variant_id` are `ON DELETE SET NULL`).
- **Two explicit state fields on orders**: `order_status` (fulfilment) and `payment_status` (money). They move independently but through allowed transitions only.

## 4. Workflows

### 4.1 Order statuses and allowed transitions
```
pending_payment ──► placed ──► confirmed ──► preparing ──► ready_for_dispatch ──► out_for_delivery ──► delivered
      │                │           │             │                  │
      └──► cancelled ◄─┴───────────┴─────────────┘   (cancel allowed until ready_for_dispatch; restores stock)
                       └──► rejected (admin, before confirmed; restores stock, triggers refund if paid)
```
Transitions are whitelisted in `OrderService::TRANSITIONS`; anything else is refused. Every change writes `order_status_history`.

### 4.2 Payment statuses
- Online: `awaiting_payment → paid` (only after server-side signature **and** API verification) / `failed` (retry allowed while stock is reserved) → `refund_pending → refunded | partially_refunded`.
- COD: `cod_due → cod_collected` (only via admin "Record collection", audited).

### 4.3 Checkout + Razorpay (online)
1. Customer submits checkout → server revalidates cart, PIN code, slot, coupon, stock; recomputes totals from DB prices.
2. In one DB transaction: `SELECT … FOR UPDATE` on inventory rows → reserve stock → insert order (`pending_payment`, `awaiting_payment`) + snapshot items + movements. An `idempotency_key` (from the checkout form token) is UNIQUE, so double-submits return the same order.
3. Server creates a Razorpay Order (amount in paise, `receipt` = order number) and stores `payments.provider_order_id`.
4. Browser opens Razorpay Checkout using **only the public key id**.
5. Razorpay returns `payment_id`, `order_id`, `signature` → server verifies HMAC-SHA256 with the key secret, fetches the payment from the API, checks amount/currency/order match, then marks paid inside a transaction (`placed`). A client "success" callback alone never marks anything paid.
6. Webhook `/payment/webhook` verifies `X-Razorpay-Signature`, inserts the event id (UNIQUE) first — duplicates are ignored — then applies the same idempotent "mark paid / mark failed" routine. This rescues payments where the browser closed mid-flow.
7. Unpaid online orders release their stock after `ONLINE_PAYMENT_HOLD_MINUTES` (cron `bin/expire-unpaid-orders.php`, also run opportunistically).

### 4.4 COD
Allowed only if COD is globally enabled, the PIN code has `cod_available = 1`, and the total ≤ COD limit. Order is created as `placed` + `cod_due`, stock reserved in the same transaction, COD fee shown before confirmation.

### 4.5 Inventory reservation policy
- Stock is **decremented at order creation** (both methods) under row locks — this is what prevents overselling.
- Restored on: customer cancellation (when allowed), admin cancel/reject, unpaid online order expiry.
- Not restored on delivery or refunds of delivered perishables (goods have left the kitchen); admins can post a manual adjustment.
- Every change is a row in `inventory_movements` with reason, reference and admin id.
- Fresh catch: admin toggles `available_today` / sets daily quantities; a product not available today cannot be added to cart or checked out.

### 4.6 Security controls
PDO prepared statements only · output escaping via `e()` · CSRF token on every POST (webhook exempt, signature-verified instead) · `session_regenerate_id` on login/logout · HttpOnly + SameSite=Lax + Secure (in production) cookies · `password_hash` (bcrypt/argon2) · login throttling per email+IP in `login_attempts` · reset tokens stored as SHA-256 hashes, 60-min expiry, single-use · role checks (`super_admin`, `manager`, `staff`) on every admin route · ownership checks on every customer resource (IDOR) · guest order tracking via order number + phone or signed random token · uploads: MIME sniffing with finfo + `getimagesize` + re-encode via GD + random file names + no PHP execution in `uploads/` · secrets only in `.env` · production logs redact keys, never show stack traces · CSP/X-Frame-Options/nosniff/Referrer-Policy headers · `Cache-Control: no-store` on account, cart, checkout, payment and admin pages.

## 5. Assumptions needing business configuration
| Item | Placeholder now | Where to change |
|---|---|---|
| Logo, phone, email, address | Brand name set to NDS Saru’s Kitchen; logo is a generated mark; contact details are demo | Admin → Settings |
| Product prices | Demo prices, flagged `is_demo_price` and shown with a "Demo price" badge | Admin → Products |
| Serviceable PIN codes, per-PIN delivery fee, COD availability | A few Bengaluru PINs as samples | Admin → Settings → Delivery |
| Delivery fee / free-delivery threshold / minimum order | ₹49 / ₹999 / ₹299 (demo) | Settings |
| COD enabled, COD fee, COD limit | On / ₹0 / ₹3000 | Settings |
| Delivery slots, same-day cut-off | 3 sample slots, 120-min cut-off | Settings → Slots |
| GST rates / tax-inclusive pricing | Prices treated as tax-inclusive, tax 0 % until configured | Settings → Tax |
| FSSAI licence number, food-safety statements | Empty — **not invented**; shown only once filled | Settings |
| Cancellation window, refund rules for perishables | Cancel allowed until "Preparing"; draft policy text marked for legal review | Settings → Policies |
| Razorpay keys, SMTP | Test-mode placeholders in `.env.example` | `.env` |
| Product photography | Generated illustrative placeholders | Upload real photos in Admin |
| Testimonials | Clearly labelled "Sample review" | Replace with real verified reviews |
