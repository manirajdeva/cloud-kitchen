<?php
use App\Services\Catalog;

/** @var ?array $category @var string $title @var array $filters @var array $carry @var string $basePath @var array $result @var array $tree */
$items = $result['items'];
$activeCount = count($carry) - (isset($carry['sort']) ? 1 : 0);
?>
<div class="container">
    <div class="page-head">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(path('/')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(path('/shop')) ?>">Shop</a></li>
                <?php if ($category && $category['parent']): ?>
                    <li class="breadcrumb-item"><a href="<?= e(path('/category/' . $category['parent']['slug'])) ?>"><?= e($category['parent']['name']) ?></a></li>
                <?php endif; ?>
                <?php if ($category): ?><li class="breadcrumb-item active" aria-current="page"><?= e($category['name']) ?></li><?php endif; ?>
            </ol>
        </nav>
        <h1><?= e($title) ?></h1>
        <?php if ($filters['q'] !== ''): ?>
            <p class="text-muted mb-0">Results for “<?= e($filters['q']) ?>”</p>
        <?php elseif ($category && $category['description']): ?>
            <p class="text-muted mb-0"><?= e($category['description']) ?></p>
        <?php endif; ?>
        <?php if ($category && $category['children']): ?>
            <div class="chip-row mt-3">
                <a class="chip active" href="<?= e(path('/category/' . $category['slug'])) ?>">All <?= e($category['name']) ?></a>
                <?php foreach ($category['children'] as $child): ?>
                    <a class="chip" href="<?= e(path('/category/' . $child['slug'])) ?>"><?= e($child['name']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($category && $category['parent']): ?>
            <div class="chip-row mt-3">
                <a class="chip" href="<?= e(path('/category/' . $category['parent']['slug'])) ?>">All <?= e($category['parent']['name']) ?></a>
                <span class="chip active"><?= e($category['name']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <aside class="col-lg-3">
            <button class="btn btn-outline-primary d-lg-none w-100 mb-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">
                Filters<?= $activeCount > 0 ? ' (' . $activeCount . ')' : '' ?>
            </button>
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filters" aria-labelledby="filters-title">
                <div class="offcanvas-header">
                    <h2 class="h5 mb-0" id="filters-title">Filters</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body d-block">
                    <form class="filter-panel" method="get" action="<?= e(path($basePath)) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="f-q">Search</label>
                            <input class="form-control" type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" maxlength="80" placeholder="Product name">
                        </div>

                        <?php if (!$category): ?>
                        <div class="mb-3">
                            <div class="form-label">Category</div>
                            <ul class="list-unstyled mb-0 cat-list">
                                <?php foreach ($tree as $top): ?>
                                    <li>
                                        <a href="<?= e(path('/category/' . $top['slug'])) ?>"><?= e($top['name']) ?></a>
                                        <?php if ($top['children']): ?>
                                            <ul class="list-unstyled ms-3">
                                                <?php foreach ($top['children'] as $child): ?>
                                                    <li><a href="<?= e(path('/category/' . $child['slug'])) ?>"><?= e($child['name']) ?></a></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label" for="f-type">Product type</label>
                            <select class="form-select" id="f-type" name="type">
                                <option value="">All types</option>
                                <?php foreach (Catalog::TYPES as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $filters['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">Price (<?= e(setting('currency_symbol', '₹')) ?>)</legend>
                            <div class="d-flex gap-2">
                                <input class="form-control" type="number" min="0" max="999999" step="1" inputmode="numeric" name="min_price" value="<?= e($filters['min_price']) ?>" placeholder="Min" aria-label="Minimum price">
                                <input class="form-control" type="number" min="0" max="999999" step="1" inputmode="numeric" name="max_price" value="<?= e($filters['max_price']) ?>" placeholder="Max" aria-label="Maximum price">
                            </div>
                        </fieldset>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="f-stock" name="availability" value="in_stock" <?= $filters['availability'] === 'in_stock' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="f-stock">In stock only</label>
                        </div>

                        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary flex-fill" type="submit">Apply</button>
                            <?php if ($activeCount > 0): ?><a class="btn btn-outline-primary" href="<?= e(path($basePath)) ?>">Clear</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </aside>

        <section class="col-lg-9" aria-label="Products">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <p class="mb-0 text-muted" role="status"><?= (int) $result['total'] ?> product<?= $result['total'] === 1 ? '' : 's' ?></p>
                <form method="get" action="<?= e(path($basePath)) ?>" class="d-flex align-items-center gap-2">
                    <?php foreach ($carry as $k => $v): if ($k === 'sort') { continue; } ?>
                        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endforeach; ?>
                    <label class="form-label mb-0 text-nowrap" for="f-sort">Sort by</label>
                    <select class="form-select" id="f-sort" name="sort" data-autosubmit>
                        <?php foreach (Catalog::SORTS as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn-sm btn-outline-primary" type="submit">Sort</button></noscript>
                </form>
            </div>

            <?php if (!$items): ?>
                <div class="panel text-center py-5">
                    <h2 class="h4">No products found</h2>
                    <p class="text-muted mx-auto">Try a different search or remove some filters.</p>
                    <a class="btn btn-primary" href="<?= e(path('/shop')) ?>">View all products</a>
                </div>
            <?php else: ?>
                <div class="row g-3 row-cols-2 row-cols-md-3">
                    <?php foreach ($items as $p): ?>
                        <div class="col"><?= $this->partial('partials/product-card', ['p' => $p]) ?></div>
                    <?php endforeach; ?>
                </div>
                <?= $this->partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'basePath' => $basePath, 'carry' => $carry]) ?>
            <?php endif; ?>
        </section>
    </div>
</div>
