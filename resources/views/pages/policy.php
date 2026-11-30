<section class="page-head">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(path('/')) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($title) ?></li></ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</section>
<section class="section-tight">
    <div class="container">
        <div class="prose">
            <?php if (trim($body) === ''): ?>
                <p class="draft-note">This page hasn't been written yet. Add the text in Admin → Settings → Policies.</p>
            <?php else: ?>
                <?php if (str_starts_with($body, 'DRAFT')): ?>
                    <p class="draft-note">Draft text — the business must review this before launch.</p>
                <?php endif; ?>
                <?php foreach (preg_split('/\R{2,}/', trim($body)) as $para): ?>
                    <p><?= nl2br(e($para)) ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
