<section class="error-page">
    <div class="container">
        <div class="code">404</div>
        <h1 class="h2 mt-3">Page not found</h1>
        <p class="text-muted mx-auto"><?= e($message ?: 'The page or product you\'re looking for isn\'t here. It may have been removed or renamed.') ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/shop')) ?>">Browse the shop</a>
    </div>
</section>
