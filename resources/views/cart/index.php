<?php
use App\Services\Catalog;

/** @var array $lines @var array $quote @var string $pin */
$hasLines = $lines !== [];
?>
<div class="container">
    <div class="page-head">
        <h1>Your cart</h1>
    </div>

    <?php if (!$hasLines): ?>
        <div class="panel text-center py-5">
            <h2 class="h4">Your cart is empty</h2>
            <p class="text-muted mx-auto">Add fresh seafood, pickles or masalas to get started.</p>
            <a class="btn btn-cta btn-lg" href="<?= e(path('/shop')) ?>">Start shopping</a>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <ul class="cart-lines list-unstyled">
                <?php foreach ($lines as $l):
                    $max = max(1, min((int) $l['stock'], 50));
                    ?>
                    <li class="cart-line<?= $l['issue'] ? ' has-issue' : '' ?>">
                        <a href="<?= e(path('/product/' . $l['slug'])) ?>" class="cart-line-img" tabindex="-1" aria-hidden="true">
                            <img src="<?= e(image_url($l['image_path'])) ?>" alt="" width="88" height="88" loading="lazy">
                        </a>
                        <div class="cart-line-main">
                            <a class="cart-line-name" href="<?= e(path('/product/' . $l['slug'])) ?>"><?= e($l['product_name']) ?></a>
                            <?php if ($l['issue']): ?><p class="cart-issue mb-1" role="alert"><?= e($l['issue']) ?></p><?php endif; ?>

                            <form method="post" action="<?= e(path('/cart/update')) ?>" class="cart-line-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="item_id" value="<?= (int) $l['item_id'] ?>">
                                <?php if (count($l['siblings']) > 1): ?>
                                    <label class="visually-hidden" for="var-<?= (int) $l['item_id'] ?>">Weight or size</label>
                                    <select class="form-select form-select-sm" id="var-<?= (int) $l['item_id'] ?>" name="variant_id" data-autosubmit>
                                        <?php foreach ($l['siblings'] as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $l['variant_id'] ? 'selected' : '' ?> <?= (int) $s['stock'] <= 0 && (int) $s['id'] !== (int) $l['variant_id'] ? 'disabled' : '' ?>>
                                                <?= e($s['name']) ?> — <?= e(money($s['sale_price'] ?? $s['price'])) ?><?= (int) $s['stock'] <= 0 ? ' (sold out)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <span class="text-muted"><?= e($l['variant_name']) ?></span>
                                <?php endif; ?>

                                <label class="visually-hidden" for="qty-<?= (int) $l['item_id'] ?>">Quantity</label>
                                <input class="form-control form-control-sm cart-qty" id="qty-<?= (int) $l['item_id'] ?>" type="number" name="quantity" value="<?= (int) $l['quantity'] ?>" min="1" max="<?= $max ?>" inputmode="numeric">
                                <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                            </form>
                            <p class="small text-muted mb-0 mt-1"><?= e(money($l['unit_price'])) ?> each<?= $l['product_type'] !== 'shelf_stable' ? ' · ' . e(Catalog::HANDLING[$l['handling']] ?? '') : '' ?></p>
                        </div>
                        <div class="cart-line-side">
                            <strong><?= e(money(from_paise((int) $l['line_total_paise']))) ?></strong>
                            <form method="post" action="<?= e(path('/cart/remove')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="item_id" value="<?= (int) $l['item_id'] ?>">
                                <button class="btn btn-link btn-sm text-danger p-0" type="submit" aria-label="Remove <?= e($l['product_name']) ?> from cart">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="<?= e(path('/shop')) ?>">&larr; Continue shopping</a>
        </div>

        <aside class="col-lg-4">
            <div class="panel cart-summary">
                <h2 class="h5 mb-3">Order summary</h2>
                <?= $this->partial('cart/summary', ['quote' => $quote]) ?>

                <?php if ($quote['free_delivery_remaining'] > 0 && $quote['serviceable'] !== false): ?>
                    <p class="small text-success mt-2 mb-0">Add <?= e(money(from_paise($quote['free_delivery_remaining']))) ?> more for free delivery.</p>
                <?php endif; ?>
                <?php if ($quote['below_minimum']): ?>
                    <div class="alert alert-warning mt-3 mb-0" role="alert">Minimum order is <?= e(money(from_paise($quote['min_order']))) ?>. Add <?= e(money(from_paise($quote['min_order'] - $quote['subtotal']))) ?> more to check out.</div>
                <?php endif; ?>
                <?php if ($quote['blocking']): ?>
                    <div class="alert alert-warning mt-3 mb-0" role="alert">Some items need attention before you can check out.</div>
                <?php endif; ?>

                <hr>
                <?php if ($quote['coupon']): ?>
                    <form method="post" action="<?= e(path('/cart/coupon/remove')) ?>" class="d-flex justify-content-between align-items-center">
                        <?= csrf_field() ?>
                        <span>Coupon <strong><?= e($quote['coupon']['code']) ?></strong> applied</span>
                        <button class="btn btn-link btn-sm p-0" type="submit">Remove</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= e(path('/cart/coupon')) ?>" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <label class="visually-hidden" for="coupon">Coupon code</label>
                        <input class="form-control" id="coupon" name="code" placeholder="Coupon code" maxlength="40" autocomplete="off">
                        <button class="btn btn-outline-primary" type="submit">Apply</button>
                    </form>
                <?php endif; ?>

                <hr>
                <form method="post" action="<?= e(path('/pincode-check')) ?>" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="cart-pin">Delivery PIN code</label>
                    <input class="form-control" id="cart-pin" name="pincode" value="<?= e($pin) ?>" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Delivery PIN code">
                    <button class="btn btn-outline-primary" type="submit">Check</button>
                </form>
                <?php if ($quote['serviceable'] === true): ?>
                    <p class="small text-success mt-2 mb-0">Delivering to <?= e($quote['area']['area_name']) ?>.</p>
                <?php elseif ($quote['serviceable'] === false): ?>
                    <p class="small text-danger mt-2 mb-0">We don't deliver to <?= e($pin) ?> yet.</p>
                <?php endif; ?>

                <?php $blocked = $quote['blocking'] || $quote['below_minimum'] || $quote['serviceable'] === false; ?>
                <a class="btn btn-cta btn-lg w-100 mt-3 <?= $blocked ? 'disabled' : '' ?>" href="<?= e(path('/checkout')) ?>" <?= $blocked ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Proceed to checkout</a>
            </div>
        </aside>
    </div>
    <?php endif; ?>
</div>
