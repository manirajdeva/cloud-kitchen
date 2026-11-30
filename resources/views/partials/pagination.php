<?php
/** @var int $page @var int $pages @var string $basePath @var array $carry */
if ($pages <= 1) {
    return;
}
$link = fn (int $n) => path($basePath) . '?' . http_build_query($carry + ['page' => $n]);
$window = array_values(array_unique(array_filter(
    array_merge([1, $pages], range(max(1, $page - 2), min($pages, $page + 2))),
    fn ($n) => $n >= 1 && $n <= $pages
)));
sort($window);
?>
<nav aria-label="Product pages" class="mt-4">
    <ul class="pagination justify-content-center flex-wrap">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $page > 1 ? e($link($page - 1)) : '#' ?>" rel="prev">Previous</a>
        </li>
        <?php $prev = 0; foreach ($window as $n): ?>
            <?php if ($n - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item <?= $n === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e($link($n)) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a>
            </li>
        <?php $prev = $n; endforeach; ?>
        <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $page < $pages ? e($link($page + 1)) : '#' ?>" rel="next">Next</a>
        </li>
    </ul>
</nav>
