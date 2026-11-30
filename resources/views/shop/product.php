<?php
use App\Services\Catalog;

/** @var array $product @var array $reviews @var array $related @var array $jsonLd */
$p = $product;
$variants = $p['variants'];
$available = (bool) $p['available_today'];
$anyStock = false;
$defaultId = null;
foreach ($variants as $v) {
    if ((int) $v['stock'] > 0) {
        $anyStock = true;
        $defaultId ??= (int) $v['id'];
    }
}
$canBuy = $available && $anyStock;
$selected = null;
foreach ($variants as $v) {
    if ((int) $v['id'] === $defaultId || ($defaultId === null && $selected === null)) {
        $selected = $v;
    }
}
$effective = fn (array $v) => $v['sale_price'] ?? $v['price'];
$cutoff = $p['order_cutoff_time'] ? date('g:i A', strtotime((string) $p['order_cutoff_time'])) : null;
$images = $p['images'] ?: [['path' => null, 'alt_text' => $p['name']]];
?>
<?php $this->start('head'); ?>
<script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php $this->stop(); ?>

<div class="container">
    <div class="page-head pb-0">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(path('/')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(path('/shop')) ?>">Shop</a></li>
                <?php if ($p['parent_category']): ?>
                    <li class="breadcrumb-item"><a href="<?= e(path('/category/' . $p['parent_category']['slug'])) ?>"><?= e($p['parent_category']['name']) ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item"><a href="<?= e(path('/category/' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($p['name']) ?></li>
            </ol>
        </nav>
    </div>

    <div class="row g-4 g-lg-5 align-items-start">
        <div class="col-md-6">
            <div class="gallery" data-gallery>
                <div class="gallery-main">
                    <img src="<?= e(image_url($images[0]['path'])) ?>" alt="<?= e($images[0]['alt_text'] ?: $p['name']) ?>" width="640" height="480" data-gallery-main>
                </div>
                <?php if (count($images) > 1): ?>
                    <ul class="gallery-thumbs list-unstyled" aria-label="Product images">
                        <?php foreach ($images as $i => $img): ?>
                            <li>
                                <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-gallery-thumb data-src="<?= e(image_url($img['path'])) ?>" data-alt="<?= e($img['alt_text'] ?: $p['name']) ?>" aria-label="Show image <?= $i + 1 ?>">
                                    <img src="<?= e(image_url($img['path'])) ?>" alt="" width="72" height="72" loading="lazy">
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-6">
            <div class="product-card-tags mb-2">
                <span class="tag tag-<?= e($p['product_type']) ?>"><?= e(Catalog::TYPES[$p['product_type']] ?? '') ?></span>
                <span class="tag"><?= e(Catalog::HANDLING[$p['handling']] ?? '') ?></span>
                <?php if ($p['is_demo']): ?><span class="tag tag-demo">Demo price &amp; content</span><?php endif; ?>
            </div>
            <h1 class="h2 mb-2"><?= e($p['name']) ?></h1>
            <p class="text-muted mb-2">SKU <?= e($p['sku']) ?> · <a href="<?= e(path('/category/' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a></p>
            <?php if ($p['review_count'] > 0): ?>
                <p class="mb-3"><a href="#reviews" class="rating-link"><span class="stars" aria-hidden="true"><?= str_repeat('★', (int) round($p['avg_rating'])) . str_repeat('☆', 5 - (int) round($p['avg_rating'])) ?></span>
                    <span class="visually-hidden"><?= e($p['avg_rating']) ?> out of 5,</span> <?= (int) $p['review_count'] ?> review<?= $p['review_count'] === 1 ? '' : 's' ?></a></p>
            <?php endif; ?>
            <?php if ($p['short_description']): ?><p class="lead fs-6"><?= e($p['short_description']) ?></p><?php endif; ?>

            <div class="product-price" aria-live="polite">
                <span class="price-now" data-price-now><?= $selected ? e(money($effective($selected))) : '' ?></span>
                <s class="price-was" data-price-was <?= ($selected && $selected['sale_price'] !== null) ? '' : 'hidden' ?>><?= $selected ? e(money($selected['price'])) : '' ?></s>
                <span class="price-basis"><?= e(Catalog::PRICE_BASIS[$p['price_basis']] ?? '') ?></span>
            </div>
            <p class="small text-muted">Inclusive of taxes where applicable. Final payable amount including delivery is shown in your cart.</p>

            <?php if (!$canBuy): ?>
                <div class="alert alert-warning" role="status">
                    <?= $available ? 'This product is currently out of stock.' : 'Not available today. Please check back tomorrow.' ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(path('/cart/add')) ?>" class="buy-form" data-buy-form>
                <?= csrf_field() ?>
                <fieldset <?= $canBuy ? '' : 'disabled' ?>>
                    <legend class="form-label">Choose weight / size<?= count($variants) > 1 ? '' : '' ?></legend>
                    <div class="variant-grid">
                        <?php foreach ($variants as $v):
                            $vStock = (int) $v['stock'];
                            $vOut = $vStock <= 0 || !$available;
                            $checked = $selected && (int) $v['id'] === (int) $selected['id'];
                            ?>
                            <div class="variant-option">
                                <input type="radio" class="btn-check" name="variant_id" id="v<?= (int) $v['id'] ?>" value="<?= (int) $v['id'] ?>"
                                       <?= $checked ? 'checked' : '' ?> <?= $vOut ? 'disabled' : '' ?>
                                       data-price="<?= e(money($effective($v))) ?>"
                                       data-was="<?= $v['sale_price'] !== null ? e(money($v['price'])) : '' ?>"
                                       data-max="<?= min($vStock, 50) ?>">
                                <label class="variant-label" for="v<?= (int) $v['id'] ?>">
                                    <span class="variant-name"><?= e($v['name']) ?></span>
                                    <span class="variant-price"><?= e(money($effective($v))) ?>
                                        <?php if ($v['sale_price'] !== null): ?><s><?= e(money($v['price'])) ?></s><?php endif; ?></span>
                                    <?php if ($vOut): ?><span class="variant-note">Sold out</span>
                                    <?php elseif ($vStock <= 5): ?><span class="variant-note warn">Only <?= $vStock ?> left</span><?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex flex-wrap align-items-end gap-3 mt-3">
                        <div>
                            <label class="form-label" for="qty">Quantity</label>
                            <div class="qty" data-qty>
                                <button type="button" data-qty-minus aria-label="Decrease quantity">−</button>
                                <input id="qty" name="quantity" type="number" value="1" min="1" max="<?= $selected ? min((int) $selected['stock'], 50) : 1 ?>" inputmode="numeric" required>
                                <button type="button" data-qty-plus aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 flex-grow-1">
                            <button class="btn btn-cta btn-lg flex-fill" type="submit">Add to cart</button>
                            <button class="btn btn-primary btn-lg flex-fill" type="submit" name="buy_now" value="1">Buy now</button>
                        </div>
                    </div>
                </fieldset>
            </form>

            <ul class="info-list mt-4">
                <li><strong>Delivery:</strong> available to serviceable PIN codes only —
                    <a href="<?= e(path('/#pincode')) ?>">check your PIN code</a>. Time slots are shown at checkout.
                    <?php if ($cutoff && $p['product_type'] === 'fresh'): ?>Orders placed before <?= e($cutoff) ?> may qualify for same-day delivery where available.<?php endif; ?></li>
                <li><strong>Handling:</strong> <?= e(Catalog::HANDLING[$p['handling']] ?? '') ?>.<?= $p['handling'] !== 'ambient' ? ' Delivered in insulated packaging.' : '' ?></li>
                <?php if ($p['shelf_life']): ?><li><strong>Shelf life:</strong> <?= e($p['shelf_life']) ?></li><?php endif; ?>
                <?php if ($p['product_type'] === 'fresh'): ?><li><strong>Weight note:</strong> fresh seafood is weighed before cleaning unless the option says “cleaned”; the delivered weight can vary slightly.</li><?php endif; ?>
            </ul>
        </div>
    </div>

    <section class="section-tight" aria-labelledby="details-title">
        <h2 id="details-title" class="h4 mb-3">Product details</h2>
        <div class="row g-3">
            <?php if ($p['description']): ?>
                <div class="col-lg-12"><div class="panel"><h3 class="h6">About this product</h3><p class="mb-0"><?= nl2br(e($p['description'])) ?></p></div></div>
            <?php endif; ?>
            <?php if ($p['preparation_instructions']): ?>
                <div class="col-md-6"><div class="panel h-100"><h3 class="h6">Preparation</h3><p class="mb-0"><?= nl2br(e($p['preparation_instructions'])) ?></p></div></div>
            <?php endif; ?>
            <?php if ($p['storage_instructions']): ?>
                <div class="col-md-6"><div class="panel h-100"><h3 class="h6">Storage</h3><p class="mb-0"><?= nl2br(e($p['storage_instructions'])) ?></p></div></div>
            <?php endif; ?>
            <?php if ($p['ingredients']): ?>
                <div class="col-md-6"><div class="panel h-100"><h3 class="h6">Ingredients</h3><p class="mb-0"><?= nl2br(e($p['ingredients'])) ?></p></div></div>
            <?php endif; ?>
            <?php if ($p['allergens']): ?>
                <div class="col-md-6"><div class="panel h-100"><h3 class="h6">Allergen information</h3><p class="mb-0"><?= e($p['allergens']) ?></p></div></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-tight" id="reviews" aria-labelledby="reviews-title">
        <h2 id="reviews-title" class="h4 mb-3">Customer reviews</h2>
        <?php if (!$reviews): ?>
            <p class="text-muted">No reviews yet.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($reviews as $rv): ?>
                    <div class="col-md-6 col-lg-4">
                        <figure class="panel review h-100 mb-0">
                            <div class="stars" role="img" aria-label="<?= (int) $rv['rating'] ?> out of 5"><?= str_repeat('★', (int) $rv['rating']) . str_repeat('☆', 5 - (int) $rv['rating']) ?></div>
                            <?php if ($rv['title'] && !$rv['is_sample']): ?><strong><?= e($rv['title']) ?></strong><?php endif; ?>
                            <blockquote class="mb-2"><?= e($rv['body']) ?></blockquote>
                            <figcaption class="small text-muted"><?= e($rv['author_name']) ?>
                                <?php if ($rv['is_sample']): ?><span class="tag tag-sample ms-1">Sample review</span><?php endif; ?></figcaption>
                        </figure>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($related): ?>
    <section class="section-tight" aria-labelledby="related-title">
        <h2 id="related-title" class="h4 mb-3">You may also like</h2>
        <div class="row g-3 row-cols-2 row-cols-lg-4">
            <?php foreach ($related as $rp): ?>
                <div class="col"><?= $this->partial('partials/product-card', ['p' => $rp]) ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
