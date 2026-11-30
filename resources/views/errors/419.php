<section class="error-page">
    <div class="container">
        <div class="code">419</div>
        <h1 class="h2 mt-3">Your session expired</h1>
        <p class="text-muted mx-auto"><?= e($message ?: 'Refresh the page and submit the form again.') ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/')) ?>">Go to the home page</a>
    </div>
</section>
