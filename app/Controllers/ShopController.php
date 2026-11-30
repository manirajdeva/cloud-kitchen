<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Services\Catalog;

/** Public catalogue: /shop, /category/{slug}, /product/{slug}. */
final class ShopController extends Controller
{
    public function index(Request $r): void
    {
        $this->listing($r, null);
    }

    public function category(Request $r): void
    {
        $category = Catalog::categoryBySlug((string) ($r->params['slug'] ?? ''));
        if (!$category) {
            $this->notFound();
        }
        $this->listing($r, $category);
    }

    public function product(Request $r): void
    {
        $product = Catalog::product((string) ($r->params['slug'] ?? ''));
        if (!$product) {
            $this->notFound();
        }

        $primary = $product['images'][0]['path'] ?? null;
        $name = setting('business_name');

        $this->view('shop/product', [
            'pageTitle'       => ($product['meta_title'] ?: $product['name']) . ' | ' . $name,
            'metaDescription' => $product['meta_description'] ?: ($product['short_description'] ?: mb_substr(strip_tags((string) $product['description']), 0, 155)),
            'canonical'       => url('/product/' . $product['slug']),
            'ogType'          => 'product',
            'ogImage'         => $primary ? url($primary) : null,
            'product'         => $product,
            'reviews'         => Catalog::reviews((int) $product['id']),
            'related'         => Catalog::related($product),
            'jsonLd'          => $this->productJsonLd($product),
        ]);
    }

    private function listing(Request $r, ?array $category): void
    {
        $sort = (string) $r->query('sort', 'featured');
        $type = (string) $r->query('type', '');
        $filters = [
            'q'            => mb_substr((string) $r->query('q', ''), 0, 80),
            'category_id'  => $category['id'] ?? null,
            'type'         => isset(Catalog::TYPES[$type]) ? $type : '',
            'availability' => $r->query('availability') === 'in_stock' ? 'in_stock' : '',
            'min_price'    => $this->money($r->query('min_price')),
            'max_price'    => $this->money($r->query('max_price')),
            'sort'         => isset(Catalog::SORTS[$sort]) ? $sort : 'featured',
        ];

        $page = max(1, (int) $r->query('page', 1));
        $result = Catalog::search($filters, $page);

        // Active filters, without page, used to build pagination / "clear" links.
        $carry = array_filter([
            'q' => $filters['q'], 'type' => $filters['type'], 'availability' => $filters['availability'],
            'min_price' => $filters['min_price'], 'max_price' => $filters['max_price'],
            'sort' => $filters['sort'] !== 'featured' ? $filters['sort'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $basePath = $category ? '/category/' . $category['slug'] : '/shop';
        $title = $category ? $category['name'] : ($filters['q'] !== '' ? 'Search results' : 'Shop all products');
        $business = setting('business_name');

        $this->view('shop/index', [
            'pageTitle'       => $title . ($result['page'] > 1 ? ' — page ' . $result['page'] : '') . ' | ' . $business,
            'metaDescription' => $category['description'] ?? 'Browse fresh seafood, homemade pickles, masalas and ready-to-cook products.',
            // Filtered / searched / sorted views are thin duplicates — keep them out of the index.
            'canonical'       => url($basePath, $result['page'] > 1 ? ['page' => $result['page']] : []),
            'noindex'         => $filters['q'] !== '' || count($carry) > 0,
            'category'        => $category,
            'title'           => $title,
            'filters'         => $filters,
            'carry'           => $carry,
            'basePath'        => $basePath,
            'result'          => $result,
            'tree'            => Catalog::categoryTree(),
        ]);
    }

    private function money(mixed $value): ?string
    {
        if (!is_string($value) || $value === '' || !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value)) {
            return null;
        }
        return $value;
    }

    private function productJsonLd(array $p): array
    {
        $images = array_map(fn ($i) => url($i['path']), $p['images']);
        $inStock = (bool) $p['available_today'] && array_sum(array_column($p['variants'], 'stock')) > 0;
        $prices = array_map(fn ($v) => $v['sale_price'] ?? $v['price'], $p['variants']);

        $data = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $p['name'],
            'sku'         => $p['sku'],
            'description' => $p['short_description'] ?: strip_tags((string) $p['description']),
            'url'         => url('/product/' . $p['slug']),
            'brand'       => ['@type' => 'Brand', 'name' => setting('business_name')],
        ];
        if ($images) {
            $data['image'] = $images;
        }
        // Demo prices are placeholders — do not publish them as real offers.
        if ($prices && !$p['is_demo']) {
            $data['offers'] = [
                '@type'         => 'AggregateOffer',
                'priceCurrency' => setting('currency_code', 'INR'),
                'lowPrice'      => min($prices),
                'highPrice'     => max($prices),
                'offerCount'    => count($prices),
                'availability'  => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ];
        }
        if ($p['real_review_count'] > 0) {
            $data['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => $p['real_avg_rating'],
                'reviewCount' => $p['real_review_count'],
            ];
        }
        return $data;
    }
}
