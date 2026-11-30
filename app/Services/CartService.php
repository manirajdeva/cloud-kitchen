<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/**
 * Cart persistence. Logged-in customers own a cart by user_id; guests own one by a random
 * session token (only its SHA-256 is stored in the database). On login a guest cart is
 * merged into the customer's cart.
 */
final class CartService
{
    public const MAX_QTY = 50;

    /** The current visitor's cart row, or null when none exists (and $create is false). */
    public static function find(bool $create = false): ?array
    {
        $userId = Auth::id();
        $raw = Session::get('cart_token');

        if ($userId !== null) {
            $cart = Database::fetch('SELECT * FROM carts WHERE user_id = :u', ['u' => $userId]);
            if (!$cart && $create) {
                $id = Database::insert('carts', ['user_id' => $userId]);
                $cart = Database::fetch('SELECT * FROM carts WHERE id = :id', ['id' => $id]);
            }
            if ($cart && $raw) {
                self::mergeGuestCart((string) $raw, (int) $cart['id']);
                $cart = Database::fetch('SELECT * FROM carts WHERE id = :id', ['id' => $cart['id']]);
            } elseif (!$cart && $raw) {
                // Adopt the guest cart as the user's cart.
                $guest = Database::fetch('SELECT id FROM carts WHERE session_token = :t AND user_id IS NULL', ['t' => hash('sha256', (string) $raw)]);
                if ($guest) {
                    Database::update('carts', ['user_id' => $userId, 'session_token' => null], 'id = :id', ['id' => $guest['id']]);
                    Session::forget('cart_token');
                    return Database::fetch('SELECT * FROM carts WHERE id = :id', ['id' => $guest['id']]);
                }
                Session::forget('cart_token');
            }
            return $cart;
        }

        if ($raw) {
            $cart = Database::fetch('SELECT * FROM carts WHERE session_token = :t', ['t' => hash('sha256', (string) $raw)]);
            if ($cart) {
                return $cart;
            }
        }
        if (!$create) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $id = Database::insert('carts', ['session_token' => hash('sha256', $token)]);
        Session::put('cart_token', $token);
        return Database::fetch('SELECT * FROM carts WHERE id = :id', ['id' => $id]);
    }

    private static function mergeGuestCart(string $raw, int $userCartId): void
    {
        $guest = Database::fetch(
            'SELECT id FROM carts WHERE session_token = :t AND user_id IS NULL',
            ['t' => hash('sha256', $raw)]
        );
        Session::forget('cart_token');
        if (!$guest || (int) $guest['id'] === $userCartId) {
            return;
        }
        Database::transaction(function () use ($guest, $userCartId) {
            Database::query(
                'INSERT INTO cart_items (cart_id, variant_id, quantity)
                 SELECT :uc, variant_id, quantity FROM cart_items WHERE cart_id = :gc
                 ON DUPLICATE KEY UPDATE quantity = LEAST(cart_items.quantity + VALUES(quantity), ' . self::MAX_QTY . ')',
                ['uc' => $userCartId, 'gc' => $guest['id']]
            );
            Database::query('DELETE FROM carts WHERE id = :id', ['id' => $guest['id']]);
        });
    }

    /** @return array{ok:bool,message:string} */
    public static function add(int $variantId, int $qty): array
    {
        if ($qty < 1 || $qty > self::MAX_QTY) {
            return ['ok' => false, 'message' => 'Choose a quantity between 1 and ' . self::MAX_QTY . '.'];
        }
        $v = self::variant($variantId);
        if (!$v || !$v['is_active'] || !$v['product_active']) {
            return ['ok' => false, 'message' => 'This product is no longer available.'];
        }
        if (!$v['available_today']) {
            return ['ok' => false, 'message' => $v['product_name'] . ' is not available today.'];
        }

        $cart = self::find(true);
        $existing = (int) Database::value(
            'SELECT quantity FROM cart_items WHERE cart_id = :c AND variant_id = :v',
            ['c' => $cart['id'], 'v' => $variantId]
        );
        $wanted = $existing + $qty;
        if ($wanted > (int) $v['stock']) {
            $left = max(0, (int) $v['stock'] - $existing);
            return ['ok' => false, 'message' => (int) $v['stock'] <= 0
                ? $v['product_name'] . ' is out of stock.'
                : ($left > 0 ? "Only {$left} more available." : 'You already have all available stock of this item in your cart.')];
        }
        if ($wanted > self::MAX_QTY) {
            return ['ok' => false, 'message' => 'Maximum ' . self::MAX_QTY . ' per item.'];
        }

        Database::query(
            'INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (:c, :v, :q)
             ON DUPLICATE KEY UPDATE quantity = :q2',
            ['c' => $cart['id'], 'v' => $variantId, 'q' => $wanted, 'q2' => $wanted]
        );
        Database::query('UPDATE carts SET updated_at = NOW() WHERE id = :id', ['id' => $cart['id']]);
        return ['ok' => true, 'message' => $v['product_name'] . ' (' . $v['name'] . ') added to your cart.'];
    }

    /** Set an item's quantity (0 removes). Item must belong to the visitor's own cart (IDOR guard). */
    public static function updateQuantity(int $itemId, int $qty): array
    {
        $item = self::ownItem($itemId);
        if (!$item) {
            return ['ok' => false, 'message' => 'Item not found in your cart.'];
        }
        if ($qty <= 0) {
            Database::query('DELETE FROM cart_items WHERE id = :id', ['id' => $itemId]);
            return ['ok' => true, 'message' => 'Item removed.'];
        }
        $qty = min($qty, self::MAX_QTY);
        $v = self::variant((int) $item['variant_id']);
        if ($v && $qty > (int) $v['stock']) {
            $qty = max(1, (int) $v['stock']);
            Database::update('cart_items', ['quantity' => $qty], 'id = :id', ['id' => $itemId]);
            return ['ok' => false, 'message' => "Only {$v['stock']} available — quantity adjusted."];
        }
        Database::update('cart_items', ['quantity' => $qty], 'id = :id', ['id' => $itemId]);
        return ['ok' => true, 'message' => 'Cart updated.'];
    }

    public static function remove(int $itemId): array
    {
        return self::updateQuantity($itemId, 0);
    }

    /** Swap an item to another variant of the same product, merging if that variant is already in the cart. */
    public static function changeVariant(int $itemId, int $newVariantId): array
    {
        $item = self::ownItem($itemId);
        if (!$item) {
            return ['ok' => false, 'message' => 'Item not found in your cart.'];
        }
        $old = self::variant((int) $item['variant_id']);
        $new = self::variant($newVariantId);
        if (!$old || !$new || (int) $old['product_id'] !== (int) $new['product_id'] || !$new['is_active']) {
            return ['ok' => false, 'message' => 'That option is not available.'];
        }
        if ((int) $new['stock'] <= 0) {
            return ['ok' => false, 'message' => 'That option is sold out.'];
        }
        if ($newVariantId === (int) $item['variant_id']) {
            return ['ok' => true, 'message' => 'Cart updated.'];
        }
        return Database::transaction(function () use ($item, $new, $newVariantId) {
            $other = Database::fetch(
                'SELECT id, quantity FROM cart_items WHERE cart_id = :c AND variant_id = :v',
                ['c' => $item['cart_id'], 'v' => $newVariantId]
            );
            $qty = min((int) $item['quantity'] + (int) ($other['quantity'] ?? 0), self::MAX_QTY, (int) $new['stock']);
            if ($other) {
                Database::update('cart_items', ['quantity' => $qty], 'id = :id', ['id' => $other['id']]);
                Database::query('DELETE FROM cart_items WHERE id = :id', ['id' => $item['id']]);
            } else {
                Database::update('cart_items', ['variant_id' => $newVariantId, 'quantity' => $qty], 'id = :id', ['id' => $item['id']]);
            }
            return ['ok' => true, 'message' => 'Cart updated.'];
        });
    }

    public static function setCoupon(?string $code): void
    {
        $cart = self::find(true);
        Database::update('carts', ['coupon_code' => $code !== null ? strtoupper($code) : null], 'id = :id', ['id' => $cart['id']]);
    }

    public static function clear(): void
    {
        $cart = self::find(false);
        if ($cart) {
            Database::query('DELETE FROM cart_items WHERE cart_id = :id', ['id' => $cart['id']]);
            Database::update('carts', ['coupon_code' => null], 'id = :id', ['id' => $cart['id']]);
        }
    }

    /**
     * Cart lines with live price and stock. A line carries an `issue` string when it cannot be bought as-is.
     * Prices always come from the database; nothing from the browser is trusted.
     */
    public static function lines(): array
    {
        $cart = self::find(false);
        if (!$cart) {
            return [];
        }
        $rows = Database::fetchAll(
            'SELECT ci.id AS item_id, ci.variant_id, ci.quantity,
                    v.name AS variant_name, v.unit_label, v.price, v.sale_price, v.is_active AS variant_active, v.sku,
                    p.id AS product_id, p.name AS product_name, p.slug, p.is_active AS product_active,
                    p.available_today, p.product_type, p.handling,
                    COALESCE(i.quantity_available, 0) AS stock,
                    (SELECT path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order LIMIT 1) AS image_path
             FROM cart_items ci
             JOIN product_variants v ON v.id = ci.variant_id
             JOIN products p ON p.id = v.product_id
             LEFT JOIN inventory i ON i.variant_id = v.id
             WHERE ci.cart_id = :c ORDER BY ci.id',
            ['c' => $cart['id']]
        );

        $variantsByProduct = [];
        foreach ($rows as &$r) {
            $r['unit_price'] = $r['sale_price'] ?? $r['price'];
            $r['line_total_paise'] = to_paise($r['unit_price']) * (int) $r['quantity'];
            $r['issue'] = null;
            if (!$r['product_active'] || !$r['variant_active']) {
                $r['issue'] = 'No longer available';
            } elseif (!$r['available_today']) {
                $r['issue'] = 'Not available today';
            } elseif ((int) $r['stock'] <= 0) {
                $r['issue'] = 'Out of stock';
            } elseif ((int) $r['quantity'] > (int) $r['stock']) {
                $r['issue'] = 'Only ' . (int) $r['stock'] . ' left — reduce quantity';
            }
            $variantsByProduct[$r['product_id']] = true;
        }
        unset($r);

        // Sibling variants so the cart can offer a size/weight switcher.
        if ($variantsByProduct) {
            $ids = array_keys($variantsByProduct);
            $ph = implode(',', array_map(fn ($n) => ':p' . $n, array_keys($ids)));
            $params = [];
            foreach ($ids as $n => $id) {
                $params['p' . $n] = (int) $id;
            }
            $sibs = Database::fetchAll(
                "SELECT v.id, v.product_id, v.name, v.price, v.sale_price, COALESCE(i.quantity_available, 0) AS stock
                 FROM product_variants v LEFT JOIN inventory i ON i.variant_id = v.id
                 WHERE v.is_active = 1 AND v.product_id IN ({$ph}) ORDER BY v.sort_order, v.id",
                $params
            );
            $grouped = [];
            foreach ($sibs as $s) {
                $grouped[$s['product_id']][] = $s;
            }
            foreach ($rows as &$r) {
                $r['siblings'] = $grouped[$r['product_id']] ?? [];
            }
            unset($r);
        }
        return $rows;
    }

    public static function couponCode(): ?string
    {
        $cart = self::find(false);
        return $cart['coupon_code'] ?? null;
    }

    private static function ownItem(int $itemId): ?array
    {
        $cart = self::find(false);
        if (!$cart) {
            return null;
        }
        return Database::fetch(
            'SELECT id, cart_id, variant_id, quantity FROM cart_items WHERE id = :i AND cart_id = :c',
            ['i' => $itemId, 'c' => $cart['id']]
        );
    }

    private static function variant(int $id): ?array
    {
        return Database::fetch(
            'SELECT v.id, v.product_id, v.name, v.is_active, p.name AS product_name, p.is_active AS product_active,
                    p.available_today, COALESCE(i.quantity_available, 0) AS stock
             FROM product_variants v
             JOIN products p ON p.id = v.product_id
             LEFT JOIN inventory i ON i.variant_id = v.id
             WHERE v.id = :id',
            ['id' => $id]
        );
    }
}
