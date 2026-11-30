<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Services\Catalog;

final class HomeController extends Controller
{
    public function index(Request $request): void
    {
        $categories = Database::fetchAll(
            'SELECT id, name, slug, description, image_path FROM categories
             WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort_order, name'
        );

        $offers = Database::fetchAll(
            'SELECT code, description FROM coupons
             WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW())
               AND (usage_limit IS NULL OR times_used < usage_limit)
             ORDER BY id LIMIT 2'
        );

        $this->view('pages/home', [
            'pageTitle'       => setting('business_name') . ' — ' . setting('tagline'),
            'metaDescription' => 'Order fresh seafood, homemade pickles, masalas and ready-to-cook products online with doorstep delivery.',
            'canonical'       => url('/'),
            'categories'      => $categories,
            'dailyCatch'      => Catalog::listing('is_daily_catch', 4),
            'bestsellers'     => Catalog::listing('is_bestseller', 4),
            'newArrivals'     => Catalog::listing('newest', 4),
            'offers'          => $offers,
            'testimonials'    => Catalog::testimonials(3),
        ]);
    }
}
