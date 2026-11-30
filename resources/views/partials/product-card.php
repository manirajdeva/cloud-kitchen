<?php
/** @var array $p product row from Catalog (price range, stock, image) */
use App\Services\Catalog;

$inStock = (bool) $p['in_stock'];
$single = (int) $p['variant_count'] === 1;
$href = path('/product/' . $p['slug']);
$basisLabel = Catalog::PRICE_BASIS[$p['price_basis']] ?? '';
$hasRange = $p['min_price'] !== $p['max_price'];
$struck = $p['base_price'] !== null && to_paise($p['base_price']) > to_paise($p['min_price']);
?>
<article class="product-card<?= $inStock ? '' : ' is-out' ?>">
    <a class="product-card-media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(image_url($p['image_path'])) ?>" alt="" width="320" height="240" loading="lazy">
        <span class="product-card-badges">
            <?php if (!$inStock): ?><span class="tag tag-out">Sold out</span>
            <?php elseif ((int) $p['max_discount_pct'] > 0): ?><span class="tag tag-sale">Save up to <?= (int) $p['max_discount_pct'] ?>%</span><?php endif; ?>
        </span>
    </a>
    <div class="product-card-body">
        <div class="product-card-tags">
            <span class="tag tag-<?= e($p['product_type']) ?>"><?= e(Catalog::TYPES[$p['product_type']] ?? '') ?></span>
            <?php if ($p['is_demo']): ?><span class="tag tag-demo" title="Demo price and content">Demo</span><?php endif; ?>
        </div>
        <h3 class="product-card-title"><a href="<?= e($href) ?>"><?= e($p['name']) ?></a></h3>
        <?php if ($p['short_description']): ?><p class="product-card-desc"><?= e($p['short_description']) ?></p><?php endif; ?>
        <div class="product-card-price">
            <span class="price-now"><?= $hasRange ? 'From ' : '' ?><?= e(money($p['min_price'])) ?></span>
            <?php if ($struck): ?><s class="price-was" aria-label="Regular price"><?= e(money($p['base_price'])) ?></s><?php endif; ?>
            <span class="price-basis"><?= e($basisLabel) ?></span>
        </div>
        <div class="product-card-actions">
            <?php if (!$inStock): ?>
                <button type="button" class="btn btn-outline-primary w-100" disabled>Sold out</button>
            <?php elseif ($single && $p['default_variant_id']): ?>
                <form method="post" action="<?= e(path('/cart/add')) ?>" data-cart-add>
                    <?= csrf_field() ?>
                    <input type="hidden" name="variant_id" value="<?= (int) $p['default_variant_id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn btn-cta w-100" type="submit">Add to cart</button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-primary w-100" href="<?= e($href) ?>">Choose options</a>
            <?php endif; ?>
        </div>
    </div>
</article>
