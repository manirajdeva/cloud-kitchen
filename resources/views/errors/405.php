<section class="error-page">
    <div class="container">
        <div class="code">405</div>
        <h1 class="h2 mt-3">That action isn't allowed here</h1>
        <p class="text-muted mx-auto"><?= e($message ?: 'Go back and try again from the page\'s own buttons.') ?></p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/')) ?>">Go to the home page</a>
    </div>
</section>
