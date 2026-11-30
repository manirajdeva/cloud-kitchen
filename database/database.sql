-- =============================================================================
-- Cloud Kitchen & Fresh Seafood Store — schema + DEMO seed data
-- MySQL 8.0.16+ / MariaDB 10.6+   ·   utf8mb4   ·   InnoDB
--
-- Import:  mysql -u root -p < database/database.sql
--          (or phpMyAdmin → Import). Creates database `cloud_kitchen`.
--
-- All prices, PIN codes, slots, coupons and reviews below are DEMO DATA and
-- must be replaced by the business before launch. No admin account is seeded:
-- create one with  php bin/create-admin.php
-- =============================================================================

CREATE DATABASE IF NOT EXISTS cloud_kitchen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cloud_kitchen;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS admin_audit_log, login_attempts, password_resets, newsletter_subscribers,
    contact_messages, site_settings, delivery_slots, serviceable_pincodes, product_reviews,
    coupon_redemptions, coupons, payment_webhook_events, payments, order_status_history,
    order_items, orders, cart_items, carts, inventory_movements, inventory, product_variants,
    product_images, products, categories, admin_users, user_addresses, users;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- Customers
-- -----------------------------------------------------------------------------
CREATE TABLE users (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(120)  NOT NULL,
    email            VARCHAR(190)  NOT NULL,
    phone            VARCHAR(15)   NOT NULL,
    password_hash    VARCHAR(255)  NOT NULL,
    status           ENUM('active','disabled') NOT NULL DEFAULT 'active',
    disabled_reason  VARCHAR(255)  NULL,
    email_verified_at DATETIME     NULL,
    last_login_at    DATETIME      NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_phone (phone),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_addresses (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    label          VARCHAR(40)  NOT NULL DEFAULT 'Home',
    full_name      VARCHAR(120) NOT NULL,
    phone          VARCHAR(15)  NOT NULL,
    house          VARCHAR(150) NOT NULL,          -- house / flat / apartment
    address_line   VARCHAR(255) NOT NULL,          -- street / area
    landmark       VARCHAR(150) NULL,
    city           VARCHAR(80)  NOT NULL,
    state          VARCHAR(80)  NOT NULL,
    pincode        CHAR(6)      NOT NULL,
    is_default     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_addr_user (user_id),
    CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Administrators (separate table & session from customers)
-- -----------------------------------------------------------------------------
CREATE TABLE admin_users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('staff','manager','super_admin') NOT NULL DEFAULT 'staff',
    status         ENUM('active','disabled') NOT NULL DEFAULT 'active',
    last_login_at  DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Catalogue
-- -----------------------------------------------------------------------------
CREATE TABLE categories (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id    INT UNSIGNED NULL,
    name         VARCHAR(100) NOT NULL,
    slug         VARCHAR(120) NOT NULL,
    description  VARCHAR(500) NULL,
    image_path   VARCHAR(255) NULL,
    sort_order   SMALLINT     NOT NULL DEFAULT 0,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cat_slug (slug),
    KEY idx_cat_parent (parent_id, is_active, sort_order),
    CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id                       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id              INT UNSIGNED NOT NULL,
    name                     VARCHAR(150) NOT NULL,
    slug                     VARCHAR(170) NOT NULL,
    sku                      VARCHAR(40)  NOT NULL,
    short_description        VARCHAR(300) NULL,
    description              TEXT         NULL,
    product_type             ENUM('fresh','frozen','ready_to_cook','shelf_stable') NOT NULL,
    handling                 ENUM('ambient','refrigerated','frozen') NOT NULL DEFAULT 'ambient',
    price_basis              ENUM('per_kg','per_500g','per_pack','per_jar','per_piece') NOT NULL DEFAULT 'per_pack',
    ingredients              TEXT         NULL,
    allergens                VARCHAR(255) NULL,
    storage_instructions     TEXT         NULL,
    preparation_instructions TEXT         NULL,
    shelf_life               VARCHAR(120) NULL,
    is_active                TINYINT(1)   NOT NULL DEFAULT 1,
    is_featured              TINYINT(1)   NOT NULL DEFAULT 0,
    is_bestseller            TINYINT(1)   NOT NULL DEFAULT 0,
    is_daily_catch           TINYINT(1)   NOT NULL DEFAULT 0,   -- appears in "Today's fresh catch"
    available_today          TINYINT(1)   NOT NULL DEFAULT 1,   -- daily availability toggle (fresh items)
    order_cutoff_time        TIME         NULL,                 -- same-day orders close at this time
    is_demo                  TINYINT(1)   NOT NULL DEFAULT 0,   -- demo price/content: shows a badge
    popularity               INT UNSIGNED NOT NULL DEFAULT 0,   -- units sold, maintained by OrderService
    meta_title               VARCHAR(160) NULL,
    meta_description         VARCHAR(255) NULL,
    created_at               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prod_slug (slug),
    UNIQUE KEY uq_prod_sku (sku),
    KEY idx_prod_cat (category_id, is_active),
    KEY idx_prod_flags (is_active, is_featured, is_bestseller, is_daily_catch),
    KEY idx_prod_type (product_type),
    KEY idx_prod_name (name),
    KEY idx_prod_created (created_at),
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL,           -- relative to public/
    alt_text    VARCHAR(190) NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_primary  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_img_product (product_id, is_primary, sort_order),
    CONSTRAINT fk_img_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every product has >= 1 variant. Prices live here (never on the order form).
CREATE TABLE product_variants (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id   INT UNSIGNED NOT NULL,
    sku          VARCHAR(50)  NOT NULL,
    name         VARCHAR(100) NOT NULL,          -- e.g. "1 kg · Cleaned"
    weight_grams INT UNSIGNED NULL,
    unit_label   VARCHAR(40)  NOT NULL,          -- e.g. "1 kg", "250 g jar", "100 g pack"
    cut_type     ENUM('whole','cleaned','sliced','steaks','fillet','deveined','rings') NULL,
    price        DECIMAL(10,2) NOT NULL,
    sale_price   DECIMAL(10,2) NULL,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order   SMALLINT     NOT NULL DEFAULT 0,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_variant_sku (sku),
    KEY idx_variant_product (product_id, is_active, sort_order),
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_variant_price CHECK (price > 0),
    CONSTRAINT chk_variant_sale CHECK (sale_price IS NULL OR (sale_price > 0 AND sale_price < price))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One stock row per variant. Locked with SELECT ... FOR UPDATE during checkout.
CREATE TABLE inventory (
    variant_id          INT UNSIGNED PRIMARY KEY,
    quantity_available  INT          NOT NULL DEFAULT 0,
    low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inv_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    CONSTRAINT chk_inv_nonneg CHECK (quantity_available >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_movements (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    variant_id      INT UNSIGNED NOT NULL,
    change_qty      INT          NOT NULL,         -- negative = stock out
    balance_after   INT          NOT NULL,
    reason          ENUM('initial','restock','order_reserved','order_released','adjustment','daily_update','sold_out','damaged') NOT NULL,
    order_id        BIGINT UNSIGNED NULL,
    admin_user_id   INT UNSIGNED NULL,
    note            VARCHAR(255) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mov_variant (variant_id, created_at),
    KEY idx_mov_order (order_id),
    CONSTRAINT fk_mov_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    CONSTRAINT fk_mov_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Cart (logged-in: user_id; guest: random session token)
-- -----------------------------------------------------------------------------
CREATE TABLE carts (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NULL,
    session_token  CHAR(64)     NULL,
    coupon_code    VARCHAR(40)  NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_user (user_id),
    UNIQUE KEY uq_cart_token (session_token),
    KEY idx_cart_updated (updated_at),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id     INT UNSIGNED NOT NULL,
    variant_id  INT UNSIGNED NOT NULL,
    quantity    SMALLINT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_variant (cart_id, variant_id),
    CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    CONSTRAINT fk_ci_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    CONSTRAINT chk_ci_qty CHECK (quantity BETWEEN 1 AND 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Delivery configuration
-- -----------------------------------------------------------------------------
CREATE TABLE serviceable_pincodes (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pincode           CHAR(6)      NOT NULL,
    area_name         VARCHAR(120) NOT NULL,
    city              VARCHAR(80)  NOT NULL,
    state             VARCHAR(80)  NOT NULL,
    delivery_fee      DECIMAL(10,2) NULL,          -- NULL → use global setting
    min_order_amount  DECIMAL(10,2) NULL,          -- NULL → use global setting
    cod_available     TINYINT(1)   NOT NULL DEFAULT 1,
    same_day_available TINYINT(1)  NOT NULL DEFAULT 1,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pincode (pincode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE delivery_slots (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label            VARCHAR(60)  NOT NULL,
    start_time       TIME         NOT NULL,
    end_time         TIME         NOT NULL,
    max_orders       SMALLINT UNSIGNED NOT NULL DEFAULT 30,   -- capacity per date
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order       SMALLINT     NOT NULL DEFAULT 0,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_slot_time CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Coupons
-- -----------------------------------------------------------------------------
CREATE TABLE coupons (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code              VARCHAR(40)  NOT NULL,
    description       VARCHAR(255) NULL,
    discount_type     ENUM('percent','fixed') NOT NULL,
    discount_value    DECIMAL(10,2) NOT NULL,
    max_discount      DECIMAL(10,2) NULL,
    min_order_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    usage_limit       INT UNSIGNED NULL,          -- total redemptions
    per_customer_limit INT UNSIGNED NOT NULL DEFAULT 1,
    times_used        INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at         DATETIME     NULL,
    ends_at           DATETIME     NULL,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupon_code (code),
    CONSTRAINT chk_coupon_value CHECK (discount_value > 0 AND (discount_type = 'fixed' OR discount_value <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Orders
-- -----------------------------------------------------------------------------
CREATE TABLE orders (
    id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number          VARCHAR(20)  NOT NULL,          -- public reference, e.g. CK2610150001
    user_id               INT UNSIGNED NULL,              -- NULL for guest checkout
    idempotency_key       CHAR(64)     NOT NULL,          -- prevents duplicate order creation
    tracking_token_hash   CHAR(64)     NOT NULL,          -- SHA-256 of secret guest tracking token

    customer_name         VARCHAR(120) NOT NULL,
    customer_phone        VARCHAR(15)  NOT NULL,
    customer_email        VARCHAR(190) NOT NULL,
    ship_house            VARCHAR(150) NOT NULL,
    ship_address_line     VARCHAR(255) NOT NULL,
    ship_landmark         VARCHAR(150) NULL,
    ship_city             VARCHAR(80)  NOT NULL,
    ship_state            VARCHAR(80)  NOT NULL,
    ship_pincode          CHAR(6)      NOT NULL,
    delivery_instructions VARCHAR(500) NULL,
    delivery_date         DATE         NULL,
    delivery_slot_id      INT UNSIGNED NULL,
    delivery_slot_label   VARCHAR(60)  NULL,              -- snapshot

    subtotal              DECIMAL(10,2) NOT NULL,
    discount_total        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_fee          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cod_fee               DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_total             DECIMAL(10,2) NOT NULL DEFAULT 0.00,  -- informational when prices are tax-inclusive
    grand_total           DECIMAL(10,2) NOT NULL,
    refunded_total        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency              CHAR(3)       NOT NULL DEFAULT 'INR',
    coupon_id             INT UNSIGNED  NULL,
    coupon_code           VARCHAR(40)   NULL,                   -- snapshot

    payment_method        ENUM('online','cod') NOT NULL,
    payment_status        ENUM('awaiting_payment','paid','failed','cod_due','cod_collected',
                               'refund_pending','refunded','partially_refunded','cancelled') NOT NULL,
    order_status          ENUM('pending_payment','placed','confirmed','preparing','ready_for_dispatch',
                               'out_for_delivery','delivered','cancelled','rejected') NOT NULL,
    payment_expires_at    DATETIME     NULL,                     -- online orders: stock released after this
    tracking_details      VARCHAR(500) NULL,                     -- courier / rider info shown to customer
    admin_notes           TEXT         NULL,                     -- internal only
    cancel_reason         VARCHAR(255) NULL,
    cancelled_by          ENUM('customer','admin','system') NULL,
    stock_released        TINYINT(1)   NOT NULL DEFAULT 0,       -- guards against double restock
    terms_accepted_at     DATETIME     NOT NULL,
    customer_ip           VARCHAR(45)  NULL,
    placed_at             DATETIME     NULL,
    delivered_at          DATETIME     NULL,
    cancelled_at          DATETIME     NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_order_number (order_number),
    UNIQUE KEY uq_order_idem (idempotency_key),
    KEY idx_order_user (user_id, created_at),
    KEY idx_order_status (order_status, created_at),
    KEY idx_order_payment (payment_method, payment_status),
    KEY idx_order_created (created_at),
    KEY idx_order_phone (customer_phone),
    KEY idx_order_email (customer_email),
    KEY idx_order_expiry (payment_status, payment_expires_at),
    KEY idx_order_slot (delivery_date, delivery_slot_id),
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_slot FOREIGN KEY (delivery_slot_id) REFERENCES delivery_slots(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
    CONSTRAINT chk_order_totals CHECK (subtotal >= 0 AND discount_total >= 0 AND grand_total >= 0 AND refunded_total <= grand_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Immutable snapshot of what was bought, at what price.
CREATE TABLE order_items (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id      BIGINT UNSIGNED NOT NULL,
    product_id    INT UNSIGNED NULL,
    variant_id    INT UNSIGNED NULL,
    product_name  VARCHAR(150) NOT NULL,
    variant_name  VARCHAR(100) NOT NULL,
    sku           VARCHAR(50)  NOT NULL,
    unit_price    DECIMAL(10,2) NOT NULL,
    quantity      SMALLINT UNSIGNED NOT NULL,
    line_total    DECIMAL(10,2) NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_oi_order (order_id),
    KEY idx_oi_product (product_id),
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    CONSTRAINT chk_oi_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_status_history (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        BIGINT UNSIGNED NOT NULL,
    from_status     VARCHAR(30) NULL,
    to_status       VARCHAR(30) NOT NULL,
    status_type     ENUM('order','payment') NOT NULL DEFAULT 'order',
    note            VARCHAR(500) NULL,
    visible_to_customer TINYINT(1) NOT NULL DEFAULT 1,
    changed_by_type ENUM('system','customer','admin') NOT NULL,
    changed_by_id   INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_osh_order (order_id, created_at),
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupon_redemptions (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coupon_id        INT UNSIGNED NOT NULL,
    order_id         BIGINT UNSIGNED NOT NULL,
    user_id          INT UNSIGNED NULL,
    customer_email   VARCHAR(190) NOT NULL,
    discount_amount  DECIMAL(10,2) NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_redemption_order (order_id),
    KEY idx_redemption_coupon_email (coupon_id, customer_email),
    CONSTRAINT fk_red_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_red_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_red_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Payments (no card data is ever stored)
-- -----------------------------------------------------------------------------
CREATE TABLE payments (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id             BIGINT UNSIGNED NOT NULL,
    provider             ENUM('razorpay','cod') NOT NULL,
    provider_order_id    VARCHAR(64)  NULL,          -- razorpay order_xxx
    provider_payment_id  VARCHAR(64)  NULL,          -- razorpay pay_xxx
    amount               DECIMAL(10,2) NOT NULL,
    currency             CHAR(3)      NOT NULL DEFAULT 'INR',
    status               ENUM('created','authorized','captured','failed','refunded','partially_refunded','collected') NOT NULL DEFAULT 'created',
    method               VARCHAR(30)  NULL,          -- upi / card / netbanking / wallet (label only)
    error_code           VARCHAR(80)  NULL,
    error_description    VARCHAR(255) NULL,
    refunded_amount      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    refund_id            VARCHAR(64)  NULL,
    collected_by         INT UNSIGNED NULL,          -- admin who recorded COD collection
    verified_at          DATETIME     NULL,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pay_provider_order (provider_order_id),
    UNIQUE KEY uq_pay_provider_payment (provider_payment_id),
    KEY idx_pay_order (order_id),
    KEY idx_pay_status (status),
    CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_admin FOREIGN KEY (collected_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotency ledger: a webhook event id is processed at most once.
CREATE TABLE payment_webhook_events (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider         VARCHAR(20)  NOT NULL DEFAULT 'razorpay',
    event_id         VARCHAR(80)  NOT NULL,
    event_type       VARCHAR(60)  NOT NULL,
    provider_order_id VARCHAR(64) NULL,
    payload          JSON         NOT NULL,
    status           ENUM('received','processed','ignored','failed') NOT NULL DEFAULT 'received',
    error_message    VARCHAR(255) NULL,
    received_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at     DATETIME     NULL,
    UNIQUE KEY uq_webhook_event (provider, event_id),
    KEY idx_webhook_order (provider_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Reviews
-- -----------------------------------------------------------------------------
CREATE TABLE product_reviews (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id    INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NULL,
    order_id      BIGINT UNSIGNED NULL,           -- set when the reviewer bought the product
    author_name   VARCHAR(80)  NOT NULL,
    rating        TINYINT UNSIGNED NOT NULL,
    title         VARCHAR(120) NULL,
    body          TEXT         NULL,
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    is_sample     TINYINT(1)   NOT NULL DEFAULT 0,   -- demo content, always labelled on the site
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_user_product (product_id, user_id),
    KEY idx_review_product (product_id, status),
    CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_rev_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT chk_rev_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Site configuration & communications
-- -----------------------------------------------------------------------------
CREATE TABLE site_settings (
    setting_key    VARCHAR(80) PRIMARY KEY,
    setting_value  MEDIUMTEXT  NULL,
    updated_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(15)  NULL,
    subject     VARCHAR(150) NOT NULL,
    message     TEXT         NOT NULL,
    status      ENUM('new','read','replied','spam') NOT NULL DEFAULT 'new',
    ip_address  VARCHAR(45)  NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contact_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_subscribers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    status       ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
    ip_address   VARCHAR(45) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Security support
-- -----------------------------------------------------------------------------
CREATE TABLE password_resets (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    token_hash   CHAR(64)     NOT NULL,         -- SHA-256 of the emailed token; raw token never stored
    expires_at   DATETIME     NOT NULL,
    used_at      DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reset_token (token_hash),
    KEY idx_reset_user (user_id),
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scope         VARCHAR(30)  NOT NULL,         -- customer | admin | track | reset | contact
    identifier    VARCHAR(190) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    successful    TINYINT(1)   NOT NULL DEFAULT 0,
    attempted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempt_lookup (scope, identifier, attempted_at),
    KEY idx_attempt_ip (scope, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_audit_log (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_user_id  INT UNSIGNED NULL,
    action         VARCHAR(80)  NOT NULL,
    entity_type    VARCHAR(50)  NULL,
    entity_id      BIGINT UNSIGNED NULL,
    details        JSON         NULL,
    ip_address     VARCHAR(45)  NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_admin (admin_user_id, created_at),
    KEY idx_audit_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- inventory_movements.order_id FK added after orders exists
ALTER TABLE inventory_movements
    ADD CONSTRAINT fk_mov_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL;


-- =============================================================================
-- DEMO SEED DATA  (replace before launch)
-- =============================================================================

INSERT INTO categories (id, parent_id, name, slug, description, image_path, sort_order) VALUES
 (1,  NULL, 'Fresh Seafood',        'fresh-seafood',       'Fish, prawns, crab and squid sourced daily.',               'assets/images/products/fish.svg',   1),
 (2,  NULL, 'Homemade Pickles',     'homemade-pickles',    'Small-batch seafood, meat and vegetarian pickles.',         'assets/images/products/jar-red.svg', 2),
 (3,  NULL, 'Cooking Ingredients',  'cooking-ingredients', 'Masalas, spice mixes, marinades and curry pastes.',         'assets/images/products/spice.svg',  3),
 (4,  NULL, 'Ready-to-Cook',        'ready-to-cook',       'Cleaned, cut and marinated — straight to the pan.',         'assets/images/products/fillet.svg', 4),
 (5,  1,    'Fish',                 'fish',                NULL, NULL, 1),
 (6,  1,    'Prawns, Crab & Squid', 'shellfish',           NULL, NULL, 2),
 (7,  2,    'Non-Veg Pickles',      'non-veg-pickles',     NULL, NULL, 1),
 (8,  2,    'Veg Pickles',          'veg-pickles',         NULL, NULL, 2),
 (9,  3,    'Masalas & Spice Mixes','masalas',             NULL, NULL, 1),
 (10, 3,    'Pastes & Marinades',   'pastes-marinades',    NULL, NULL, 2),
 (11, 4,    'Cleaned & Cut',        'cleaned-and-cut',     NULL, NULL, 1),
 (12, 4,    'Marinated',            'marinated',           NULL, NULL, 2);

INSERT INTO products
 (id, category_id, name, slug, sku, short_description, description, product_type, handling, price_basis,
  ingredients, allergens, storage_instructions, preparation_instructions, shelf_life,
  is_featured, is_bestseller, is_daily_catch, order_cutoff_time, is_demo, popularity) VALUES
 (1, 5, 'Fresh Sea Fish', 'fresh-sea-fish', 'SF-FISH',
  'Today''s sea fish, available whole or cleaned and cut to order.',
  'Seasonal sea fish selected from the day''s catch. The species on offer changes daily — the business updates this listing each morning. Choose whole, cleaned or sliced at checkout. Weights are pre-cleaning unless stated.',
  'fresh', 'refrigerated', 'per_kg', 'Fish', 'Fish',
  'Keep refrigerated at 0–4 °C and cook within 24 hours of delivery, or freeze at −18 °C.',
  'Rinse under cold water before cooking.', 'Cook within 24 hours (refrigerated)',
  1, 1, 1, '12:00:00', 1, 42),
 (2, 6, 'Fresh Prawns', 'fresh-prawns', 'SF-PRAWN',
  'Medium-size fresh prawns, whole or cleaned & deveined.',
  'Fresh prawns graded for size. Choose whole (head-on) or cleaned and deveined.',
  'fresh', 'refrigerated', 'per_kg', 'Prawns', 'Crustaceans (shellfish)',
  'Keep refrigerated at 0–4 °C and cook within 24 hours, or freeze at −18 °C.',
  'Rinse well; cook until the flesh turns opaque.', 'Cook within 24 hours (refrigerated)',
  1, 1, 1, '12:00:00', 1, 55),
 (3, 6, 'Fresh Crab', 'fresh-crab', 'SF-CRAB',
  'Fresh crab, whole or cleaned.',
  'Fresh crab sold by weight. Cleaned option has shell cracked and gills removed.',
  'fresh', 'refrigerated', 'per_kg', 'Crab', 'Crustaceans (shellfish)',
  'Keep refrigerated at 0–4 °C and cook the same day.', 'Scrub shell before cooking.', 'Cook the same day',
  0, 0, 1, '11:00:00', 1, 18),
 (4, 6, 'Squid', 'squid', 'SF-SQUID',
  'Fresh squid, whole or cleaned and cut into rings.',
  'Tender squid, ideal for fry and roast. Choose whole or cleaned rings.',
  'fresh', 'refrigerated', 'per_kg', 'Squid', 'Molluscs',
  'Keep refrigerated at 0–4 °C and cook within 24 hours.', 'Cook quickly on high heat to keep it tender.', 'Cook within 24 hours (refrigerated)',
  0, 0, 1, '12:00:00', 1, 21),
 (5, 11, 'Cleaned and Cut Fish', 'cleaned-and-cut-fish', 'RTC-FISHCUT',
  'Kitchen-cleaned fish, cut into curry pieces. Pick your pack size.',
  'Fish cleaned, scaled and cut into curry-size pieces in our kitchen. Net weight after cleaning.',
  'ready_to_cook', 'refrigerated', 'per_pack', 'Fish', 'Fish',
  'Keep refrigerated at 0–4 °C and cook within 24 hours.', 'Ready to cook — rinse and add to your curry.', 'Cook within 24 hours (refrigerated)',
  1, 0, 0, '12:00:00', 1, 33),
 (6, 7, 'Homemade Fish Pickle', 'homemade-fish-pickle', 'PK-FISH',
  'Spicy fish pickle made in small batches.',
  'Fried fish pieces in a tangy, spicy masala. Made in small batches in our kitchen.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Fish (confirm full allergen list)',
  'Store in a cool, dry place. Refrigerate after opening and always use a dry spoon.', NULL, 'Best before: see label',
  1, 1, 0, NULL, 1, 64),
 (7, 7, 'Homemade Prawn Pickle', 'homemade-prawn-pickle', 'PK-PRAWN',
  'Coastal-style prawn pickle.',
  'Prawns roasted and pickled in a spicy masala.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Crustaceans (confirm full allergen list)',
  'Store in a cool, dry place. Refrigerate after opening; use a dry spoon.', NULL, 'Best before: see label',
  1, 1, 0, NULL, 1, 58),
 (8, 7, 'Spicy Chicken Pickle', 'spicy-chicken-pickle', 'PK-CHICKEN',
  'Boneless chicken pickle with a fiery kick.',
  'Boneless chicken pieces slow-cooked in spices and oil.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Confirm allergen list',
  'Store in a cool, dry place. Refrigerate after opening; use a dry spoon.', NULL, 'Best before: see label',
  0, 1, 0, NULL, 1, 40),
 (9, 7, 'Mutton Pickle', 'mutton-pickle', 'PK-MUTTON',
  'Rich mutton pickle with whole spices.',
  'Tender mutton pieces pickled in a rich, spiced oil.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Confirm allergen list',
  'Store in a cool, dry place. Refrigerate after opening; use a dry spoon.', NULL, 'Best before: see label',
  0, 0, 0, NULL, 1, 12),
 (10, 8, 'Homemade Mango Pickle', 'homemade-mango-pickle', 'PK-MANGO',
  'Classic raw-mango pickle.',
  'Raw mango pieces in a traditional spiced oil.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Confirm allergen list (e.g. mustard)',
  'Store in a cool, dry place. Use a dry spoon.', NULL, 'Best before: see label',
  1, 0, 0, NULL, 1, 37),
 (11, 8, 'Mixed Vegetable Pickle', 'mixed-vegetable-pickle', 'PK-MIXVEG',
  'Tangy mixed vegetable pickle.',
  'A mix of seasonal vegetables pickled in spices.',
  'shelf_stable', 'ambient', 'per_jar', 'DEMO — business to supply the recipe ingredient list', 'Confirm allergen list',
  'Store in a cool, dry place. Use a dry spoon.', NULL, 'Best before: see label',
  0, 0, 0, NULL, 1, 9),
 (12, 9, 'Fish Curry Masala', 'fish-curry-masala', 'IN-FCMASALA',
  'Blend for coastal-style fish curry.',
  'Roasted and ground spice blend for fish curry.',
  'shelf_stable', 'ambient', 'per_pack', 'DEMO — business to supply the blend ingredient list', 'Confirm allergen list',
  'Store in an airtight container away from moisture and sunlight.', 'Use about 2 tbsp per 500 g fish (adjust to taste).', 'Best before: see pack',
  0, 1, 0, NULL, 1, 29),
 (13, 9, 'Seafood Spice Mix', 'seafood-spice-mix', 'IN-SEASPICE',
  'All-purpose rub for fry and tawa seafood.',
  'Spice mix for frying or roasting fish, prawns and squid.',
  'shelf_stable', 'ambient', 'per_pack', 'DEMO — business to supply the blend ingredient list', 'Confirm allergen list',
  'Store in an airtight container away from moisture and sunlight.', 'Mix with lemon juice and salt; marinate 20 minutes.', 'Best before: see pack',
  0, 0, 0, NULL, 1, 15),
 (14, 10, 'Homemade Curry Paste', 'homemade-curry-paste', 'IN-CURRYPASTE',
  'Ready curry base — choose your pack size.',
  'Cooked onion-tomato-coconut curry base. Add seafood or vegetables and simmer.',
  'shelf_stable', 'refrigerated', 'per_pack', 'DEMO — business to supply the recipe ingredient list', 'Confirm allergen list',
  'Refrigerate after opening and use within the period stated on the pack.', 'Add 1 cup water per 200 g paste and simmer.', 'Best before: see pack',
  0, 0, 0, NULL, 1, 11),
 (15, 12, 'Marinated Fish Fry Kit', 'marinated-fish-fry-kit', 'RTC-FISHFRY',
  'Cleaned fish slices in our fry masala — ready for the pan.',
  'Fish slices marinated in our seafood spice mix. Shallow-fry and serve.',
  'ready_to_cook', 'refrigerated', 'per_pack', 'DEMO — fish + spice mix; business to confirm', 'Fish (confirm full allergen list)',
  'Keep refrigerated at 0–4 °C and cook within 24 hours.', 'Shallow-fry 3–4 minutes per side on medium heat.', 'Cook within 24 hours (refrigerated)',
  1, 0, 0, '12:00:00', 1, 19),
 (16, 6, 'Frozen Peeled Prawns', 'frozen-peeled-prawns', 'FZ-PRAWN',
  'Peeled & deveined prawns, frozen for convenience.',
  'Cleaned prawns, frozen and packed. Delivered frozen in insulated packaging.',
  'frozen', 'frozen', 'per_pack', 'Prawns', 'Crustaceans (shellfish)',
  'Keep frozen at −18 °C or below. Do not refreeze once thawed.', 'Thaw in the refrigerator overnight before cooking.', 'See pack (frozen)',
  0, 0, 0, NULL, 1, 7);

INSERT INTO product_images (product_id, path, alt_text, sort_order, is_primary) VALUES
 (1,  'assets/images/products/fish.svg',      'Fresh sea fish (illustration)', 0, 1),
 (1,  'assets/images/products/fillet.svg',    'Cleaned fish slices (illustration)', 1, 0),
 (2,  'assets/images/products/prawn.svg',     'Fresh prawns (illustration)', 0, 1),
 (3,  'assets/images/products/crab.svg',      'Fresh crab (illustration)', 0, 1),
 (4,  'assets/images/products/squid.svg',     'Squid (illustration)', 0, 1),
 (5,  'assets/images/products/fillet.svg',    'Cleaned and cut fish (illustration)', 0, 1),
 (6,  'assets/images/products/jar-red.svg',   'Fish pickle jar (illustration)', 0, 1),
 (7,  'assets/images/products/jar-orange.svg','Prawn pickle jar (illustration)', 0, 1),
 (8,  'assets/images/products/jar-red.svg',   'Chicken pickle jar (illustration)', 0, 1),
 (9,  'assets/images/products/jar-brown.svg', 'Mutton pickle jar (illustration)', 0, 1),
 (10, 'assets/images/products/jar-yellow.svg','Mango pickle jar (illustration)', 0, 1),
 (11, 'assets/images/products/jar-green.svg', 'Mixed vegetable pickle jar (illustration)', 0, 1),
 (12, 'assets/images/products/spice.svg',     'Fish curry masala pack (illustration)', 0, 1),
 (13, 'assets/images/products/spice.svg',     'Seafood spice mix pack (illustration)', 0, 1),
 (14, 'assets/images/products/jar-orange.svg','Curry paste (illustration)', 0, 1),
 (15, 'assets/images/products/fillet.svg',    'Marinated fish slices (illustration)', 0, 1),
 (16, 'assets/images/products/prawn.svg',     'Frozen prawns (illustration)', 0, 1);

-- DEMO PRICES — not actual business prices.
INSERT INTO product_variants (id, product_id, sku, name, weight_grams, unit_label, cut_type, price, sale_price, sort_order) VALUES
 (1,  1, 'SF-FISH-1KG-W',  '1 kg, Whole',              1000, '1 kg',        'whole',    480.00, NULL,   1),
 (2,  1, 'SF-FISH-500-W',  '500 g, Whole',              500, '500 g',       'whole',    250.00, NULL,   2),
 (3,  1, 'SF-FISH-1KG-C',  '1 kg, Cleaned',            1000, '1 kg',        'cleaned',  540.00, 499.00, 3),
 (4,  1, 'SF-FISH-1KG-S',  '1 kg, Sliced',             1000, '1 kg',        'sliced',   560.00, NULL,   4),
 (5,  2, 'SF-PRAWN-1KG-W', '1 kg, Whole',              1000, '1 kg',        'whole',    620.00, NULL,   1),
 (6,  2, 'SF-PRAWN-500-W', '500 g, Whole',              500, '500 g',       'whole',    320.00, NULL,   2),
 (7,  2, 'SF-PRAWN-500-D', '500 g, Cleaned & deveined', 500, '500 g',       'deveined', 420.00, 389.00, 3),
 (8,  3, 'SF-CRAB-1KG-W',  '1 kg, Whole',              1000, '1 kg',        'whole',    520.00, NULL,   1),
 (9,  3, 'SF-CRAB-1KG-C',  '1 kg, Cleaned',            1000, '1 kg',        'cleaned',  580.00, NULL,   2),
 (10, 4, 'SF-SQUID-1KG-W', '1 kg, Whole',              1000, '1 kg',        'whole',    450.00, NULL,   1),
 (11, 4, 'SF-SQUID-500-R', '500 g, Cleaned rings',      500, '500 g',       'rings',    290.00, NULL,   2),
 (12, 5, 'RTC-FC-250',     '250 g pack',                 250, '250 g',       'cleaned',  160.00, NULL,   1),
 (13, 5, 'RTC-FC-500',     '500 g pack',                 500, '500 g',       'cleaned',  299.00, 279.00, 2),
 (14, 5, 'RTC-FC-1KG',     '1 kg pack',                 1000, '1 kg',        'cleaned',  560.00, NULL,   3),
 (15, 6, 'PK-FISH-250',    '250 g jar',                  250, '250 g jar',   NULL,       299.00, NULL,   1),
 (16, 7, 'PK-PRAWN-250',   '250 g jar',                  250, '250 g jar',   NULL,       349.00, 319.00, 1),
 (17, 8, 'PK-CHICKEN-250', '250 g jar',                  250, '250 g jar',   NULL,       289.00, NULL,   1),
 (18, 9, 'PK-MUTTON-250',  '250 g jar',                  250, '250 g jar',   NULL,       399.00, NULL,   1),
 (19, 10,'PK-MANGO-250',   '250 g jar',                  250, '250 g jar',   NULL,       149.00, NULL,   1),
 (20, 11,'PK-MIXVEG-250',  '250 g jar',                  250, '250 g jar',   NULL,       149.00, 129.00, 1),
 (21, 12,'IN-FCM-100',     '100 g pack',                 100, '100 g pack',  NULL,        89.00, NULL,   1),
 (22, 13,'IN-SSM-100',     '100 g pack',                 100, '100 g pack',  NULL,        99.00, NULL,   1),
 (23, 14,'IN-CP-200',      '200 g pack',                 200, '200 g pack',  NULL,       129.00, NULL,   1),
 (24, 14,'IN-CP-500',      '500 g pack',                 500, '500 g pack',  NULL,       289.00, 259.00, 2),
 (25, 15,'RTC-FF-500',     '500 g pack',                 500, '500 g pack',  'sliced',   349.00, NULL,   1),
 (26, 16,'FZ-PRAWN-500',   '500 g pack',                 500, '500 g pack',  'deveined', 399.00, NULL,   1);

INSERT INTO inventory (variant_id, quantity_available, low_stock_threshold) VALUES
 (1,15,4),(2,20,4),(3,10,4),(4,8,4),(5,12,4),(6,18,4),(7,3,4),(8,6,3),(9,4,3),(10,10,3),(11,12,3),
 (12,25,5),(13,20,5),(14,10,5),(15,40,8),(16,35,8),(17,30,8),(18,0,5),(19,50,10),(20,45,10),
 (21,60,10),(22,55,10),(23,30,6),(24,20,6),(25,12,4),(26,25,5);

INSERT INTO inventory_movements (variant_id, change_qty, balance_after, reason, note)
SELECT variant_id, quantity_available, quantity_available, 'initial', 'Demo seed stock' FROM inventory;

-- DEMO serviceable areas — replace with the business's actual delivery zones.
INSERT INTO serviceable_pincodes (pincode, area_name, city, state, delivery_fee, min_order_amount, cod_available, same_day_available, is_active) VALUES
 ('560001', 'MG Road (demo)',        'Bengaluru', 'Karnataka', NULL,  NULL,   1, 1, 1),
 ('560034', 'Koramangala (demo)',    'Bengaluru', 'Karnataka', NULL,  NULL,   1, 1, 1),
 ('560038', 'Indiranagar (demo)',    'Bengaluru', 'Karnataka', NULL,  NULL,   1, 1, 1),
 ('560066', 'Whitefield (demo)',     'Bengaluru', 'Karnataka', 79.00, 499.00, 0, 0, 1),
 ('560076', 'BTM Layout (demo)',     'Bengaluru', 'Karnataka', NULL,  NULL,   1, 1, 1),
 ('560100', 'Electronic City (demo)','Bengaluru', 'Karnataka', 99.00, 599.00, 0, 0, 0);

INSERT INTO delivery_slots (label, start_time, end_time, max_orders, sort_order) VALUES
 ('Morning, 7–10 AM',     '07:00:00', '10:00:00', 25, 1),
 ('Midday, 11 AM–2 PM',   '11:00:00', '14:00:00', 25, 2),
 ('Evening, 5–8 PM',      '17:00:00', '20:00:00', 30, 3);

INSERT INTO coupons (code, description, discount_type, discount_value, max_discount, min_order_amount, usage_limit, per_customer_limit, starts_at, ends_at) VALUES
 ('WELCOME10', 'DEMO: 10% off your first order (max ₹150)', 'percent', 10.00, 150.00, 499.00, NULL, 1, NULL, NULL),
 ('FLAT50',    'DEMO: ₹50 off orders above ₹799',           'fixed',   50.00, NULL,   799.00, 500,  3, NULL, NULL);

-- Clearly labelled SAMPLE reviews (is_sample = 1 shows a "Sample review" badge).
INSERT INTO product_reviews (product_id, user_id, author_name, rating, title, body, status, is_sample) VALUES
 (2, NULL, 'Sample Customer A', 5, 'Sample review', 'This is placeholder review text to preview the layout. Replace with real, verified customer reviews.', 'approved', 1),
 (6, NULL, 'Sample Customer B', 4, 'Sample review', 'Placeholder text — shown only to demonstrate how reviews appear on the site.', 'approved', 1),
 (1, NULL, 'Sample Customer C', 5, 'Sample review', 'Placeholder text for layout preview. Not a real customer opinion.', 'approved', 1);

INSERT INTO site_settings (setting_key, setting_value) VALUES
 ('business_name', 'NDS Saru’s Kitchen'),
 ('tagline', 'Fresh seafood & homemade pickles'),
 ('contact_phone', '+91 90000 00000'),
 ('contact_email', 'hello@example.com'),
 ('business_address', 'Demo address — update in Admin → Settings, Bengaluru, Karnataka'),
 ('fssai_license', ''),
 ('delivery_fee', '49.00'),
 ('free_delivery_threshold', '999.00'),
 ('min_order_amount', '299.00'),
 ('cod_enabled', '1'),
 ('cod_fee', '0.00'),
 ('cod_max_order_amount', '3000.00'),
 ('tax_inclusive', '1'),
 ('tax_rate_percent', '0'),
 ('delivery_slots_enabled', '1'),
 ('same_day_cutoff_minutes', '120'),
 ('max_days_ahead', '3'),
 ('cancel_allowed_until', 'confirmed'),
 ('about_content', 'DRAFT — Replace with your story: who you are, where your kitchen is, how you source and prepare your products. Do not include certifications or claims you cannot verify.'),
 ('policy_privacy', 'DRAFT — FOR LEGAL REVIEW BEFORE PUBLISHING.\n\nWe collect your name, phone number, email and delivery address to process and deliver orders. Online payments are processed by Razorpay; we do not store card numbers or CVVs. We use your contact details to send order updates. We do not sell your personal data. Contact us to access, correct or delete your data.'),
 ('policy_terms', 'DRAFT — FOR LEGAL REVIEW BEFORE PUBLISHING.\n\nPrices and availability may change. Fresh seafood is sold by weight; final weight may vary slightly from the selected weight. Orders are confirmed only after acceptance by the kitchen. We may cancel orders that cannot be fulfilled and will refund any payment received.'),
 ('policy_refund', 'DRAFT — FOR LEGAL REVIEW BEFORE PUBLISHING.\n\nOrders can be cancelled by the customer until they are confirmed by the kitchen. Because fresh and perishable products cannot be resold, returns are accepted only for items that arrive damaged, spoiled or incorrect — report within 2 hours of delivery with photos. Approved refunds for online payments are issued to the original payment method.'),
 ('policy_delivery', 'DRAFT — FOR LEGAL REVIEW BEFORE PUBLISHING.\n\nWe deliver only to listed PIN codes. Delivery slots are confirmed at checkout subject to availability. Chilled and frozen items are packed in insulated packaging; please refrigerate or freeze immediately on receipt.');
