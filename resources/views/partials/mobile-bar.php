<?php use App\Services\Auth; $count = cart_count(); ?>
<nav class="mobile-bar" aria-label="Quick links">
    <a href="<?= e(path('/')) ?>" class="<?= active_if('/') ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 11 12 4l9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>Home
    </a>
    <a href="<?= e(path('/shop')) ?>" class="<?= active_if('/shop') ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12c3-5 8-7 13-5l5-3v16l-5-3c-5 2-10 0-13-5z"/></svg>Shop
    </a>
    <a href="<?= e(path('/cart')) ?>" class="<?= active_if('/cart') ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20.5" r="1.3"/><circle cx="17" cy="20.5" r="1.3"/></svg>Cart
        <span class="cart-count" data-cart-count data-count="<?= (int) $count ?>"><?= $count > 0 ? (int) $count : '' ?></span>
    </a>
    <a href="<?= e(path(Auth::check() ? '/account' : '/login')) ?>" class="<?= active_if('/account') ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>Account
    </a>
</nav>
