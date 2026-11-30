<?php
/** @var array $categories @var array $dailyCatch @var array $bestsellers @var array $newArrivals @var array $offers @var array $testimonials */
$grid = function (array $items): void { ?>
    <div class="row g-3 row-cols-2 row-cols-lg-4">
        <?php foreach ($items as $p): ?>
            <div class="col"><?= $this->partial('partials/product-card', ['p' => $p]) ?></div>
        <?php endforeach; ?>
    </div>
<?php };
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="hero-eyebrow">Cloud kitchen &amp; fresh seafood store</p>
                <h1>Fresh Seafood, Authentic Pickles, Delivered to Your Door.</h1>
                <p class="lead">Order today's catch, small-batch pickles and our own masalas. Pick a delivery slot at checkout and pay online or on delivery.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-cta btn-lg" href="<?= e(path('/shop')) ?>">Shop now</a>
                    <a class="btn btn-light-on-dark btn-lg" href="<?= e(path('/category/fresh-seafood')) ?>">Explore products</a>
                </div>
                <ul class="hero-points">
                    <li>Packed chilled in insulated boxes</li>
                    <li>Secure payments via Razorpay</li>
                    <li>Cash on delivery in selected areas</li>
                </ul>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <img class="hero-art" src="<?= e(asset('images/products/fish.svg')) ?>" alt="" width="420" height="320">
            </div>
        </div>
    </div>
</section>

<section class="section-tight" aria-labelledby="cats-title">
    <div class="container">
        <div class="section-head"><h2 id="cats-title">Shop by category</h2></div>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-sm-6 col-lg-3">
                    <a class="cat-tile" href="<?= e(path('/category/' . $cat['slug'])) ?>">
                        <img src="<?= e(image_url($cat['image_path'])) ?>" alt="" width="72" height="72" loading="lazy">
                        <span>
                            <h3><?= e($cat['name']) ?></h3>
                            <p><?= e($cat['description']) ?></p>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($dailyCatch): ?>
<section class="section-tight" aria-labelledby="catch-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="catch-title">Today's fresh catch</h2>
                <p>Availability is updated daily — sold-out items are marked.</p>
            </div>
            <a href="<?= e(path('/category/fresh-seafood')) ?>">View all seafood</a>
        </div>
        <?php $grid($dailyCatch); ?>
    </div>
</section>
<?php endif; ?>

<?php if ($offers): ?>
<section class="section-tight" aria-label="Offers">
    <div class="container">
        <div class="row g-3">
            <?php foreach ($offers as $i => $o): ?>
                <div class="col-md-6">
                    <div class="promo promo-<?= $i % 2 ?>">
                        <span class="promo-code"><?= e($o['code']) ?></span>
                        <p class="mb-0"><?= e($o['description']) ?></p>
                        <small>Apply at checkout. Terms apply.</small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($bestsellers): ?>
<section class="section-tight" aria-labelledby="best-title">
    <div class="container">
        <div class="section-head"><h2 id="best-title">Bestsellers</h2><a href="<?= e(path('/shop') . '?sort=popular') ?>">See more</a></div>
        <?php $grid($bestsellers); ?>
    </div>
</section>
<?php endif; ?>

<?php if ($newArrivals): ?>
<section class="section-tight" aria-labelledby="new-title">
    <div class="container">
        <div class="section-head"><h2 id="new-title">New arrivals</h2><a href="<?= e(path('/shop') . '?sort=newest') ?>">See more</a></div>
        <?php $grid($newArrivals); ?>
    </div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="why-title">
    <div class="container">
        <div class="section-head"><h2 id="why-title">Why choose us</h2></div>
        <div class="row g-3">
            <?php foreach ([
                ['Freshness first', 'Seafood availability is updated every day, so you only see what is actually in stock.'],
                ['Careful handling', 'Chilled and frozen items travel in insulated packaging with clear storage instructions.'],
                ['Clean kitchen', 'Cleaned and cut in our kitchen. Ingredients and allergens are listed on every product.'],
                ['Secure payments', 'Pay online through Razorpay or choose cash on delivery in selected areas. We never see your card details.'],
            ] as [$h, $t]): ?>
                <div class="col-sm-6 col-lg-3"><div class="panel h-100"><h3><?= e($h) ?></h3><p class="mb-0 text-muted"><?= e($t) ?></p></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-tight pin-section" id="pincode" aria-labelledby="pin-title">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <h2 id="pin-title">Do we deliver to you?</h2>
                <p class="text-muted mb-0">Enter your PIN code to see delivery availability and charges. Delivery time slots are confirmed at checkout.</p>
            </div>
            <div class="col-lg-6">
                <form method="post" action="<?= e(path('/pincode-check')) ?>" data-pincode-form class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="pincode-input">PIN code</label>
                    <input class="form-control form-control-lg" id="pincode-input" name="pincode" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit PIN code" autocomplete="postal-code" required>
                    <button class="btn btn-primary btn-lg" type="submit">Check</button>
                </form>
                <p class="mt-2 mb-0" data-pincode-result role="status" aria-live="polite"></p>
            </div>
        </div>
    </div>
</section>

<?php if ($testimonials): ?>
<section class="section" aria-labelledby="reviews-title">
    <div class="container">
        <div class="section-head"><h2 id="reviews-title">What customers say</h2></div>
        <div class="row g-3">
            <?php foreach ($testimonials as $t): ?>
                <div class="col-md-4">
                    <figure class="panel review h-100 mb-0">
                        <div class="stars" role="img" aria-label="<?= (int) $t['rating'] ?> out of 5"><?= str_repeat('★', (int) $t['rating']) . str_repeat('☆', 5 - (int) $t['rating']) ?></div>
                        <blockquote class="mb-2"><?= e($t['body']) ?></blockquote>
                        <figcaption class="small text-muted"><?= e($t['author_name']) ?> on <?= e($t['product_name']) ?>
                            <?php if ($t['is_sample']): ?><span class="tag tag-sample ms-1">Sample review</span><?php endif; ?></figcaption>
                    </figure>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section-tight newsletter" aria-labelledby="news-title">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-lg-6">
                <h2 id="news-title">New catches and offers, in your inbox</h2>
                <p class="mb-0">Occasional emails only. Unsubscribe any time.</p>
            </div>
            <div class="col-lg-6">
                <form method="post" action="<?= e(path('/newsletter')) ?>" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="news-email">Email address</label>
                    <input class="form-control form-control-lg" id="news-email" type="email" name="email" placeholder="you@example.com" maxlength="190" autocomplete="email" required>
                    <div class="visually-hidden" aria-hidden="true"><label>Leave blank <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <button class="btn btn-cta btn-lg" type="submit">Subscribe</button>
                </form>
            </div>
        </div>
    </div>
</section>
