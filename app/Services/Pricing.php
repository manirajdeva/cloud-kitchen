<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Single source of truth for order maths. Used by the cart page and, again, by checkout /
 * order creation, so the amount a customer sees is the amount they are charged.
 * All arithmetic is in integer paise; DECIMAL strings are converted at the edges.
 */
final class Pricing
{
    /**
     * @param array       $lines  from CartService::lines()
     * @param ?string     $pin    delivery PIN code, if known
     * @param string      $method 'online' | 'cod'
     * @return array<string,mixed>
     */
    public static function quote(array $lines, ?string $couponCode, ?string $pin, string $method = 'online', ?string $email = null, ?int $userId = null): array
    {
        $subtotal = 0;
        $blocking = false;
        foreach ($lines as $l) {
            $subtotal += (int) $l['line_total_paise'];
            $blocking = $blocking || $l['issue'] !== null;
        }

        // Coupon
        $coupon = null;
        $couponError = null;
        $discount = 0;
        if ($couponCode !== null && $couponCode !== '' && $subtotal > 0) {
            $res = self::applyCoupon($couponCode, $subtotal, $email, $userId);
            $coupon = $res['coupon'];
            $couponError = $res['error'];
            $discount = $res['discount'];
        }

        // Delivery area
        $area = null;
        $serviceable = null; // null = PIN not entered yet
        if ($pin !== null && $pin !== '') {
            $area = Database::fetch(
                'SELECT pincode, area_name, city, state, delivery_fee, min_order_amount, cod_available, same_day_available
                 FROM serviceable_pincodes WHERE pincode = :p AND is_active = 1',
                ['p' => $pin]
            );
            $serviceable = $area !== null;
        }

        $feeSetting = $area['delivery_fee'] ?? Settings::get('delivery_fee', '0');
        $minSetting = $area['min_order_amount'] ?? Settings::get('min_order_amount', '0');
        $freeAbove = to_paise(Settings::get('free_delivery_threshold', '0'));
        $afterDiscount = max(0, $subtotal - $discount);

        $deliveryFee = ($subtotal === 0 || ($freeAbove > 0 && $afterDiscount >= $freeAbove)) ? 0 : to_paise($feeSetting);
        $minOrder = to_paise($minSetting);

        $codFee = 0;
        if ($method === 'cod') {
            $codFee = to_paise(Settings::get('cod_fee', '0'));
        }

        // Tax: prices are normally tax-inclusive (tax is informational); otherwise added on top.
        $rate = (float) Settings::get('tax_rate_percent', '0');
        $inclusive = Settings::get('tax_inclusive', '1') === '1';
        $ratePaise = (int) round($rate * 100); // percent in hundredths
        $tax = 0;
        if ($ratePaise > 0) {
            $tax = $inclusive
                ? intdiv($afterDiscount * $ratePaise * 1 + intdiv(10000 + $ratePaise, 2), 10000 + $ratePaise)
                : intdiv($afterDiscount * $ratePaise + 5000, 10000);
        }
        $grand = $afterDiscount + $deliveryFee + $codFee + ($inclusive ? 0 : $tax);

        $codLimit = to_paise(Settings::get('cod_max_order_amount', '0'));
        $codAllowed = Settings::get('cod_enabled') === '1'
            && ($area === null || (int) $area['cod_available'] === 1)
            && ($codLimit === 0 || $grand <= $codLimit);

        return [
            'subtotal'        => $subtotal,
            'discount'        => $discount,
            'coupon'          => $coupon,
            'coupon_error'    => $couponError,
            'delivery_fee'    => $deliveryFee,
            'delivery_estimated' => $area === null,
            'cod_fee'         => $codFee,
            'tax'             => $tax,
            'tax_inclusive'   => $inclusive,
            'grand'           => $grand,
            'min_order'       => $minOrder,
            'below_minimum'   => $subtotal > 0 && $subtotal < $minOrder,
            'free_delivery_threshold' => $freeAbove,
            'free_delivery_remaining' => ($freeAbove > 0 && $afterDiscount < $freeAbove && $subtotal > 0) ? $freeAbove - $afterDiscount : 0,
            'area'            => $area,
            'serviceable'     => $serviceable,
            'cod_allowed'     => $codAllowed,
            'cod_limit'       => $codLimit,
            'blocking'        => $blocking,
            'item_count'      => array_sum(array_map(fn ($l) => (int) $l['quantity'], $lines)),
        ];
    }

    /** @return array{coupon:?array,error:?string,discount:int} */
    public static function applyCoupon(string $code, int $subtotalPaise, ?string $email = null, ?int $userId = null): array
    {
        $c = Database::fetch('SELECT * FROM coupons WHERE code = :c', ['c' => strtoupper(trim($code))]);
        $fail = fn (string $m) => ['coupon' => null, 'error' => $m, 'discount' => 0];

        if (!$c || !$c['is_active']) {
            return $fail('That coupon code is not valid.');
        }
        $now = time();
        if ($c['starts_at'] && strtotime($c['starts_at']) > $now) {
            return $fail('That coupon is not active yet.');
        }
        if ($c['ends_at'] && strtotime($c['ends_at']) < $now) {
            return $fail('That coupon has expired.');
        }
        if ($c['usage_limit'] !== null && (int) $c['times_used'] >= (int) $c['usage_limit']) {
            return $fail('That coupon has been fully redeemed.');
        }
        if ($subtotalPaise < to_paise($c['min_order_amount'])) {
            return $fail('Add items worth ' . money($c['min_order_amount']) . ' or more to use this coupon.');
        }
        if ($email !== null || $userId !== null) {
            $used = (int) Database::value(
                'SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_id = :c AND (customer_email = :e OR (:u IS NOT NULL AND user_id = :u2))',
                ['c' => $c['id'], 'e' => mb_strtolower((string) $email), 'u' => $userId, 'u2' => $userId]
            );
            if ($used >= (int) $c['per_customer_limit']) {
                return $fail('You have already used this coupon the maximum number of times.');
            }
        }

        if ($c['discount_type'] === 'percent') {
            $discount = intdiv($subtotalPaise * to_paise($c['discount_value']) + 5000, 10000);
            if ($c['max_discount'] !== null) {
                $discount = min($discount, to_paise($c['max_discount']));
            }
        } else {
            $discount = to_paise($c['discount_value']);
        }
        $discount = min($discount, $subtotalPaise);

        return ['coupon' => $c, 'error' => null, 'discount' => $discount];
    }
}
