<section class="error-page">
    <div class="container">
        <div class="code">500</div>
        <h1 class="h2 mt-3">Something went wrong on our side</h1>
        <p class="text-muted mx-auto">The problem has been logged. Try again in a minute. If you were paying, check your order status before paying again.</p>
        <a class="btn btn-primary mt-2" href="<?= e(path('/track-order')) ?>">Check order status</a>
        <?php if (!empty($debugTrace)): ?>
            <pre class="text-start mt-4 p-3 bg-white border small" style="white-space:pre-wrap"><?= e($debugTrace) ?></pre>
        <?php endif; ?>
    </div>
</section>
