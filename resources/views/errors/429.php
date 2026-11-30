<section class="error-page">
    <div class="container">
        <div class="code">429</div>
        <h1 class="h2 mt-3">Too many requests</h1>
        <p class="text-muted mx-auto"><?= e($message ?: 'Wait a few minutes, then try again.') ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/')) ?>">Go to the home page</a>
    </div>
</section>
