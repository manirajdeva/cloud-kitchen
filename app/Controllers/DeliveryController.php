<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;

/** PIN code serviceability checker (home page, product page, cart). */
final class DeliveryController extends Controller
{
    private const MAX_CHECKS_PER_MINUTE = 20;

    public function check(Request $r): void
    {
        $pin = preg_replace('/\D/', '', (string) $r->input('pincode', ''));

        if ($this->rateLimited($r->ip())) {
            $this->respond($r, ['ok' => false, 'message' => 'Too many checks. Please wait a minute and try again.'], 429);
        }

        $v = Validator::make(['pincode' => $pin], ['pincode' => 'required|pincode']);
        if ($v->fails()) {
            $this->respond($r, ['ok' => false, 'message' => $v->errors()['pincode']], 422);
        }

        $row = self::lookup($pin);
        if (!$row) {
            $this->respond($r, [
                'ok' => true, 'serviceable' => false,
                'message' => "Sorry, we don't deliver to {$pin} yet.",
            ]);
        }

        $fee = $row['delivery_fee'] ?? setting('delivery_fee', '0');
        $min = $row['min_order_amount'] ?? setting('min_order_amount', '0');
        $freeAbove = setting('free_delivery_threshold', '0');
        $codOk = setting('cod_enabled') === '1' && (int) $row['cod_available'] === 1;

        // Remember the PIN so the cart/checkout can pre-fill it.
        Session::put('pincode', $pin);

        $this->respond($r, [
            'ok'          => true,
            'serviceable' => true,
            'area'        => $row['area_name'] . ', ' . $row['city'],
            'delivery_fee' => money($fee),
            'free_above'  => (float) $freeAbove > 0 ? money($freeAbove) : null,
            'min_order'   => (float) $min > 0 ? money($min) : null,
            'cod'         => $codOk,
            'message'     => 'Good news — we deliver to ' . $row['area_name'] . '. Delivery slots and charges are confirmed at checkout.',
        ]);
    }

    /** @return ?array active serviceable PIN row */
    public static function lookup(string $pin): ?array
    {
        return Database::fetch(
            'SELECT pincode, area_name, city, state, delivery_fee, min_order_amount, cod_available, same_day_available
             FROM serviceable_pincodes WHERE pincode = :p AND is_active = 1',
            ['p' => $pin]
        );
    }

    private function rateLimited(string $ip): bool
    {
        $count = (int) Database::value(
            "SELECT COUNT(*) FROM login_attempts WHERE scope = 'pincode' AND ip_address = :ip
               AND attempted_at > (NOW() - INTERVAL 1 MINUTE)",
            ['ip' => $ip]
        );
        if ($count >= self::MAX_CHECKS_PER_MINUTE) {
            return true;
        }
        Database::insert('login_attempts', ['scope' => 'pincode', 'identifier' => 'check', 'ip_address' => $ip, 'successful' => 1]);
        return false;
    }

    private function respond(Request $r, array $payload, int $status = 200): never
    {
        if ($r->wantsJson()) {
            Response::json($payload, $status);
        }
        Session::flash(($payload['ok'] ?? false) && ($payload['serviceable'] ?? false) ? 'success' : 'error', $payload['message']);
        Response::back('/#pincode');
    }
}
