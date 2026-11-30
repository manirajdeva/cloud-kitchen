<?php
/** @var \App\Core\View $this */
$businessName = setting('business_name');
$title = $pageTitle ?? $businessName;
$description = $metaDescription ?? 'Fresh seafood, homemade pickles and cooking ingredients delivered to your door.';
$canonical = $canonical ?? null;
$noindex = $noindex ?? false;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
    <?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base" content="<?= e(rtrim(path('/'), '/')) ?>">
    <meta name="theme-color" content="#0e3b4a">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?= $this->yield('head') ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<?= $this->partial('partials/header') ?>

<main id="main">
    <?= $this->partial('partials/flash') ?>
    <?= $this->yield('content') ?>
</main>

<?= $this->partial('partials/footer') ?>
<?= $this->partial('partials/mobile-bar') ?>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?= $this->yield('scripts') ?>
</body>
</html>
