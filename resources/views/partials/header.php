<?php
use App\Services\Auth;
$count = cart_count();
$threshold = setting('free_delivery_threshold');
?>
<?php if ((float) $threshold > 0): ?>
<div class="strip">Free delivery on orders above <?= e(money($threshold)) ?> in serviceable areas. <a href="<?= e(path('/delivery-policy')) ?>">Delivery details</a></div>
<?php endif; ?>

<header class="site-header">
    <nav class="navbar navbar-expand-lg py-2" aria-label="Main">
        <div class="container gap-2">
            <a class="brand me-lg-3" href="<?= e(path('/')) ?>"><?= $this->partial('partials/brand') ?></a>

            <div class="d-flex align-items-center order-lg-3 ms-auto gap-1">
                <a class="icon-btn d-none d-lg-inline-flex" href="<?= e(path(Auth::check() ? '/account' : '/login')) ?>" aria-label="<?= Auth::check() ? 'My account' : 'Log in' ?>">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                </a>
                <a class="icon-btn" href="<?= e(path('/cart')) ?>" aria-label="Cart, <?= (int) $count ?> items">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20.5" r="1.3"/><circle cx="17" cy="20.5" r="1.3"/></svg>
                    <span class="cart-count" data-cart-count data-count="<?= (int) $count ?>"><?= $count > 0 ? (int) $count : '' ?></span>
                </a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Open menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2" id="mainNav">
                <ul class="navbar-nav site-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link <?= active_if('/shop') ?>" href="<?= e(path('/shop')) ?>">Shop all</a></li>
                    <li class="nav-item"><a class="nav-link <?= active_if('/category/fresh-seafood') ?>" href="<?= e(path('/category/fresh-seafood')) ?>">Seafood</a></li>
                    <li class="nav-item"><a class="nav-link <?= active_if('/category/homemade-pickles') ?>" href="<?= e(path('/category/homemade-pickles')) ?>">Pickles</a></li>
                    <li class="nav-item"><a class="nav-link <?= active_if('/category/cooking-ingredients') ?>" href="<?= e(path('/category/cooking-ingredients')) ?>">Masalas</a></li>
                    <li class="nav-item"><a class="nav-link <?= active_if('/category/ready-to-cook') ?>" href="<?= e(path('/category/ready-to-cook')) ?>">Ready to cook</a></li>
                    <li class="nav-item"><a class="nav-link <?= active_if('/track-order') ?>" href="<?= e(path('/track-order')) ?>">Track order</a></li>
                </ul>
                <form class="header-search my-2 my-lg-0" role="search" action="<?= e(path('/shop')) ?>" method="get">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <label class="visually-hidden" for="q">Search products</label>
                    <input class="form-control" type="search" id="q" name="q" placeholder="Search prawns, pickle, masala" value="<?= e($_GET['q'] ?? '') ?>" maxlength="80">
                </form>
            </div>
        </div>
    </nav>
</header>
