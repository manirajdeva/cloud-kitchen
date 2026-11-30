<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Read-side catalogue queries (listing, search, product page). All SQL is prepared.
 * "Effective price" of a variant = sale_price when set, otherwise price.
 */
final class Catalog
{
    public const PER_PAGE = 12;

    public const SORTS = [
        'featured'   => 'Featured',
        'popular'    => 'Most popular',
        'newest'     => 'Newest',
        'price_asc'  => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    public const TYPES = [
        'fresh'         => 'Fresh',
        'frozen'        => 'Frozen',
        'ready_to_cook' => 'Ready to cook',
        'shelf_stable'  => 'Shelf-stable',
    ];

    public const PRICE_BASIS = [
        'per_kg'    => 'Price per kg',
        'per_500g'  => 'Price per 500 g',
        'per_pack'  => 'Price per pack',
        'per_jar'   => 'Price per jar',
        'per_piece' => 'Price per piece',
    ];

    public const HANDLING = [
        'ambient'      => 'Store at room temperature',
        'refrigerated' => 'Keep refrigerated',
        'frozen'       => 'Keep frozen',
    ];

    public const CUTS = [
        'whole' => 'Whole', 'cleaned' => 'Cleaned', 'sliced' => 'Sliced', 'steaks' => 'Steaks',
        'fillet' => 'Fillet', 'deveined' => 'Cleaned & deveined', 'rings' => 'Rings',
    ];

    /** Shared SELECT: one row per product with price range, stock and primary image. */
    private const BASE_SELECT = "
        SELECT p.id, p.name, p.slug, p.short_description, p.product_type, p.handling, p.price_basis,
               p.is_featured, p.is_bestseller, p.is_daily_catch, p.available_today, p.is_demo,
               p.popularity, p.created_at, p.order_cutoff_time,
               agg.min_price, agg.max_price, agg.variant_count, agg.stock, agg.max_discount_pct,
               (SELECT v2.price FROM product_variants v2
                 WHERE v2.product_id = p.id AND v2.is_active = 1
                 ORDER BY COALESCE(v2.sale_price, v2.price), v2.id LIMIT 1) AS base_price,
               (SELECT v3.id FROM product_variants v3 LEFT JOIN inventory i3 ON i3.variant_id = v3.id
                 WHERE v3.product_id = p.id AND v3.is_active = 1 AND COALESCE(i3.quantity_available, 0) > 0
                 ORDER BY COALESCE(v3.sale_price, v3.price), v3.id LIMIT 1) AS default_variant_id,
               img.path AS image_path, img.alt_text AS image_alt,
               (p.available_today = 1 AND agg.stock > 0) AS in_stock
        FROM products p
        JOIN (
            SELECT v.product_id,
                   MIN(COALESCE(v.sale_price, v.price)) AS min_price,
                   MAX(COALESCE(v.sale_price, v.price)) AS max_price,
                   COUNT(*) AS variant_count,
                   COALESCE(SUM(i.quantity_available), 0) AS stock,
                   COALESCE(MAX(CASE WHEN v.sale_price IS NOT NULL
                                     THEN ROUND((v.price - v.sale_price) / v.price * 100) END), 0) AS max_discount_pct
            FROM product_variants v
            LEFT JOIN inventory i ON i.variant_id = v.id
            WHERE v.is_active = 1
            GROUP BY v.product_id
        ) agg ON agg.product_id = p.id
        LEFT JOIN product_images img ON img.product_id = p.id AND img.is_primary = 1
        WHERE p.is_active = 1";

    /** Top-level categories, each with its active children. */
    public static function categoryTree(): array
    {
        $rows = Database::fetchAll(
            'SELECT id, parent_id, name, slug, description, image_path FROM categories
             WHERE is_active = 1 ORDER BY sort_order, name'
        );
        $tree = [];
        foreach ($rows as $row) {
            if ($row['parent_id'] === null) {
                $tree[$row['id']] = $row + ['children' => []];
            }
        }
        foreach ($rows as $row) {
            if ($row['parent_id'] !== null && isset($tree[$row['parent_id']])) {
                $tree[$row['parent_id']]['children'][] = $row;
            }
        }
        return array_values($tree);
    }

    public static function categoryBySlug(string $slug): ?array
    {
        $cat = Database::fetch(
            'SELECT id, parent_id, name, slug, description, image_path FROM categories
             WHERE slug = :s AND is_active = 1',
            ['s' => $slug]
        );
        if (!$cat) {
            return null;
        }
        $cat['parent'] = $cat['parent_id']
            ? Database::fetch('SELECT id, name, slug FROM categories WHERE id = :id AND is_active = 1', ['id' => $cat['parent_id']])
            : null;
        $cat['children'] = Database::fetchAll(
            'SELECT id, name, slug FROM categories WHERE parent_id = :id AND is_active = 1 ORDER BY sort_order, name',
            ['id' => $cat['id']]
        );
        return $cat;
    }

    /**
     * Filtered, sorted, paginated product list.
     *
     * @param array{q?:string,category_id?:int,type?:string,availability?:string,min_price?:?float,max_price?:?float,sort?:string} $f
     * @return array{items:array,total:int,page:int,pages:int,per_page:int}
     */
    public static function search(array $f, int $page = 1, int $perPage = self::PER_PAGE): array
    {
        [$where, $params] = self::filters($f);

        $sort = $f['sort'] ?? 'featured';
        $order = match ($sort) {
            'popular'    => 'p.popularity DESC, p.id DESC',
            'newest'     => 'p.created_at DESC, p.id DESC',
            'price_asc'  => 'agg.min_price ASC, p.id ASC',
            'price_desc' => 'agg.min_price DESC, p.id ASC',
            default      => 'p.is_featured DESC, p.popularity DESC, p.id ASC',
        };

        $total = (int) Database::value(
            'SELECT COUNT(*) FROM (' . self::BASE_SELECT . $where . ') t',
            $params
        );
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $items = Database::fetchAll(
            self::BASE_SELECT . $where . ' ORDER BY ' . $order . ' LIMIT :lim OFFSET :off',
            $params + ['lim' => $perPage, 'off' => ($page - 1) * $perPage]
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }

    /** Curated lists for the home page. $flag is a whitelisted products column. */
    public static function listing(string $flag, int $limit = 4): array
    {
        $allowed = ['is_featured', 'is_bestseller', 'is_daily_catch'];
        if ($flag === 'newest') {
            $extra = '';
            $order = 'p.created_at DESC, p.id DESC';
        } elseif (in_array($flag, $allowed, true)) {
            $extra = " AND p.{$flag} = 1";
            $order = 'p.popularity DESC, p.id ASC';
        } else {
            throw new \InvalidArgumentException('Unknown listing flag.');
        }
        return Database::fetchAll(
            self::BASE_SELECT . $extra . ' ORDER BY ' . $order . ' LIMIT :lim',
            ['lim' => $limit]
        );
    }

    public static function product(string $slug): ?array
    {
        $p = Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.parent_id AS category_parent_id
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.slug = :s AND p.is_active = 1',
            ['s' => $slug]
        );
        if (!$p) {
            return null;
        }
        $p['parent_category'] = $p['category_parent_id']
            ? Database::fetch('SELECT name, slug FROM categories WHERE id = :id', ['id' => $p['category_parent_id']])
            : null;
        $p['images'] = Database::fetchAll(
            'SELECT path, alt_text FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order, id',
            ['id' => $p['id']]
        );
        $p['variants'] = Database::fetchAll(
            'SELECT v.id, v.sku, v.name, v.unit_label, v.weight_grams, v.cut_type, v.price, v.sale_price,
                    COALESCE(i.quantity_available, 0) AS stock
             FROM product_variants v LEFT JOIN inventory i ON i.variant_id = v.id
             WHERE v.product_id = :id AND v.is_active = 1 ORDER BY v.sort_order, v.id',
            ['id' => $p['id']]
        );
        $rating = Database::fetch(
            "SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating,
                    COALESCE(SUM(is_sample = 0), 0) AS real_cnt,
                    COALESCE(AVG(CASE WHEN is_sample = 0 THEN rating END), 0) AS real_avg
             FROM product_reviews WHERE product_id = :id AND status = 'approved'",
            ['id' => $p['id']]
        );
        $p['review_count'] = (int) $rating['cnt'];
        $p['avg_rating'] = round((float) $rating['avg_rating'], 1);
        // Structured data must only describe genuine reviews, never demo samples.
        $p['real_review_count'] = (int) $rating['real_cnt'];
        $p['real_avg_rating'] = round((float) $rating['real_avg'], 1);
        return $p;
    }

    public static function reviews(int $productId, int $limit = 10): array
    {
        return Database::fetchAll(
            "SELECT author_name, rating, title, body, is_sample, created_at
             FROM product_reviews WHERE product_id = :id AND status = 'approved'
             ORDER BY created_at DESC LIMIT :lim",
            ['id' => $productId, 'lim' => $limit]
        );
    }

    /** Related = same category first, then the parent category, never the product itself. */
    public static function related(array $product, int $limit = 4): array
    {
        return Database::fetchAll(
            self::BASE_SELECT . ' AND p.id <> :self
             ORDER BY (p.category_id = :cat) DESC, p.popularity DESC LIMIT :lim',
            ['self' => $product['id'], 'cat' => $product['category_id'], 'lim' => $limit]
        );
    }

    /** Sample reviews for the home-page testimonials (always labelled as samples). */
    public static function testimonials(int $limit = 3): array
    {
        return Database::fetchAll(
            "SELECT r.author_name, r.rating, r.body, r.is_sample, p.name AS product_name
             FROM product_reviews r JOIN products p ON p.id = r.product_id
             WHERE r.status = 'approved' ORDER BY r.created_at DESC LIMIT :lim",
            ['lim' => $limit]
        );
    }

    /** @return array{0:string,1:array} WHERE fragment (starts with AND) and bound params */
    private static function filters(array $f): array
    {
        $where = '';
        $params = [];

        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
            $where .= ' AND (p.name LIKE :q1 OR p.short_description LIKE :q2 OR p.sku LIKE :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }

        if (!empty($f['category_id'])) {
            // The category itself plus its direct children.
            $where .= ' AND (p.category_id = :cat1 OR p.category_id IN (SELECT id FROM categories WHERE parent_id = :cat2))';
            $params += ['cat1' => (int) $f['category_id'], 'cat2' => (int) $f['category_id']];
        }

        if (!empty($f['type']) && isset(self::TYPES[$f['type']])) {
            $where .= ' AND p.product_type = :type';
            $params['type'] = $f['type'];
        }

        if (($f['availability'] ?? '') === 'in_stock') {
            $where .= ' AND p.available_today = 1 AND agg.stock > 0';
        }

        if (isset($f['min_price']) && $f['min_price'] !== null) {
            $where .= ' AND agg.max_price >= :minp';
            $params['minp'] = number_format((float) $f['min_price'], 2, '.', '');
        }
        if (isset($f['max_price']) && $f['max_price'] !== null) {
            $where .= ' AND agg.min_price <= :maxp';
            $params['maxp'] = number_format((float) $f['max_price'], 2, '.', '');
        }

        return [$where, $params];
    }
}
