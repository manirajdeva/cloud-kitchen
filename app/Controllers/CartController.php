<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CartService;
use App\Services\Pricing;

final class CartController extends Controller
{
    public function show(Request $r): void
    {
        $lines = CartService::lines();
        $pin = (string) Session::get('pincode', '');
        $quote = Pricing::quote($lines, CartService::couponCode(), $pin !== '' ? $pin : null);

        // A coupon that stopped being valid is dropped with a notice rather than silently kept.
        if ($quote['coupon_error'] !== null && CartService::couponCode() !== null) {
            CartService::setCoupon(null);
            Session::flash('warning', $quote['coupon_error']);
            Response::redirect('/cart');
        }

        $this->view('cart/index', [
            'pageTitle' => 'Your cart | ' . setting('business_name'),
            'noindex'   => true,
            'lines'     => $lines,
            'quote'     => $quote,
            'pin'       => $pin,
        ]);
    }

    public function add(Request $r): void
    {
        $result = CartService::add((int) $r->input('variant_id', 0), (int) $r->input('quantity', 1));

        if ($r->wantsJson()) {
            Response::json($result + ['count' => self::count()], $result['ok'] ? 200 : 422);
        }
        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            Response::back('/cart');
        }
        if ($r->input('buy_now') === '1') {
            Response::redirect('/checkout');
        }
        Session::flash('success', $result['message']);
        Response::back('/cart');
    }

    public function update(Request $r): void
    {
        $itemId = (int) $r->input('item_id', 0);
        $result = ['ok' => true, 'message' => 'Cart updated.'];

        $variantId = (int) $r->input('variant_id', 0);
        if ($variantId > 0) {
            $result = CartService::changeVariant($itemId, $variantId);
        }
        if ($result['ok'] && $r->input('quantity') !== null) {
            $result = CartService::updateQuantity($itemId, (int) $r->input('quantity'));
        }
        $this->done($r, $result);
    }

    public function remove(Request $r): void
    {
        $this->done($r, CartService::remove((int) $r->input('item_id', 0)));
    }

    public function applyCoupon(Request $r): void
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $r->input('code', '')));
        if ($code === '') {
            $this->done($r, ['ok' => false, 'message' => 'Enter a coupon code.']);
        }
        $subtotal = 0;
        foreach (CartService::lines() as $l) {
            $subtotal += (int) $l['line_total_paise'];
        }
        $res = Pricing::applyCoupon($code, $subtotal, null, \App\Services\Auth::id());
        if ($res['error'] !== null) {
            $this->done($r, ['ok' => false, 'message' => $res['error']]);
        }
        CartService::setCoupon($code);
        $this->done($r, ['ok' => true, 'message' => "Coupon {$code} applied."]);
    }

    public function removeCoupon(Request $r): void
    {
        CartService::setCoupon(null);
        $this->done($r, ['ok' => true, 'message' => 'Coupon removed.']);
    }

    private function done(Request $r, array $result): never
    {
        if ($r->wantsJson()) {
            Response::json($result + ['count' => self::count()], $result['ok'] ? 200 : 422);
        }
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        Response::redirect('/cart');
    }

    private static function count(): int
    {
        $cart = CartService::find(false);
        return $cart
            ? (int) Database::value('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id = :c', ['c' => $cart['id']])
            : 0;
    }
}
