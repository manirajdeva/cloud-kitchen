<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $counts = Database::fetch(
            "SELECT
                COUNT(*)                                                         AS total_orders,
                SUM(DATE(created_at) = CURDATE())                                AS today_orders,
                SUM(order_status IN ('pending_payment','placed'))                AS pending,
                SUM(order_status IN ('confirmed','preparing'))                   AS preparing,
                SUM(order_status IN ('ready_for_dispatch','out_for_delivery'))   AS dispatched,
                SUM(order_status = 'delivered')                                  AS delivered,
                SUM(order_status IN ('cancelled','rejected'))                    AS cancelled,
                COALESCE(SUM(CASE WHEN payment_status IN ('paid','cod_collected','partially_refunded') THEN grand_total - refunded_total END), 0) AS sales,
                COALESCE(SUM(CASE WHEN payment_status = 'cod_due' AND order_status NOT IN ('cancelled','rejected') THEN grand_total END), 0) AS cod_outstanding
             FROM orders"
        ) ?? [];

        $lowStock = Database::fetchAll(
            'SELECT p.name, v.name AS variant, i.quantity_available, i.low_stock_threshold
             FROM inventory i
             JOIN product_variants v ON v.id = i.variant_id
             JOIN products p ON p.id = v.product_id
             WHERE p.is_active = 1 AND v.is_active = 1 AND i.quantity_available <= i.low_stock_threshold
             ORDER BY i.quantity_available ASC LIMIT 10'
        );

        $bestsellers = Database::fetchAll(
            "SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.order_status NOT IN ('cancelled','rejected','pending_payment')
             GROUP BY oi.product_name ORDER BY qty DESC LIMIT 5"
        );

        $this->adminView('dashboard', [
            'pageTitle'   => 'Dashboard',
            'counts'      => $counts,
            'lowStock'    => $lowStock,
            'bestsellers' => $bestsellers,
        ]);
    }
}
