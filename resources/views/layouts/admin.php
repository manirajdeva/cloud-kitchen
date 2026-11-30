<?php
use App\Services\AdminAuth;
$admin = AdminAuth::user();
$nav = [
    ['/admin', 'Dashboard', 'staff'],
    ['/admin/orders', 'Orders', 'staff'],
    ['/admin/products', 'Products', 'manager'],
    ['/admin/inventory', 'Inventory', 'staff'],
    ['/admin/categories', 'Categories', 'manager'],
    ['/admin/customers', 'Customers', 'manager'],
    ['/admin/coupons', 'Coupons', 'manager'],
    ['/admin/reviews', 'Reviews', 'manager'],
    ['/admin/messages', 'Messages', 'staff'],
    ['/admin/settings', 'Settings', 'super_admin'],
    ['/admin/admins', 'Admin users', 'super_admin'],
];
$current = \App\Core\Request::capture()->path;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($pageTitle ?? 'Admin') . ' · Admin · ' . setting('business_name')) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base" content="<?= e(rtrim(path('/'), '/')) ?>">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="admin-shell">
    <aside class="admin-side offcanvas-lg offcanvas-start" tabindex="-1" id="adminSide" aria-label="Admin navigation">
        <div class="admin-side-head">
            <a class="brand brand-inverse" href="<?= e(path('/admin')) ?>"><?= $this->partial('partials/brand') ?></a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSide" aria-label="Close menu"></button>
        </div>
        <nav>
            <?php foreach ($nav as [$href, $label, $role]): ?>
                <?php if (!AdminAuth::hasRole($role)) continue; ?>
                <?php $isActive = $href === '/admin' ? $current === '/admin' : str_starts_with($current, $href); ?>
                <a class="admin-link <?= $isActive ? 'active' : '' ?>" href="<?= e(path($href)) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-side-foot">
            <a class="admin-link" href="<?= e(path('/')) ?>" target="_blank" rel="noopener">View store</a>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-top">
            <button class="btn btn-sm btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSide" aria-controls="adminSide">Menu</button>
            <h1 class="admin-title"><?= e($pageTitle ?? 'Admin') ?></h1>
            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="small text-muted d-none d-sm-inline"><?= e($admin['name'] ?? '') ?> (<?= e(status_label($admin['role'] ?? '')) ?>)</span>
                <form method="post" action="<?= e(path('/admin/logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Sign out</button>
                </form>
            </div>
        </header>
        <main id="main" class="admin-content">
            <?= $this->partial('partials/flash') ?>
            <?= $this->yield('content') ?>
        </main>
    </div>
</div>
<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
<?= $this->yield('scripts') ?>
</body>
</html>
