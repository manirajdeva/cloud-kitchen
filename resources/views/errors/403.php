<section class="error-page">
    <div class="container">
        <div class="code">403</div>
        <h1 class="h2 mt-3">You can't open this page</h1>
        <p class="text-muted mx-auto"><?= e($message ?: 'Your account doesn\'t have access to this page.') ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/')) ?>">Go to the home page</a>
    </div>
</section>
