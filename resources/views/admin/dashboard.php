<?php
$c = $counts;
$stats = [
    ['Total orders', (int) ($c['total_orders'] ?? 0), false],
    ['Orders today', (int) ($c['today_orders'] ?? 0), false],
    ['Awaiting confirmation', (int) ($c['pending'] ?? 0), (int) ($c['pending'] ?? 0) > 0],
    ['Being prepared', (int) ($c['preparing'] ?? 0), false],
    ['Dispatched', (int) ($c['dispatched'] ?? 0), false],
    ['Delivered', (int) ($c['delivered'] ?? 0), false],
    ['Cancelled / rejected', (int) ($c['cancelled'] ?? 0), false],
];
?>
<div class="row g-3 mb-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat"><div class="label">Sales (verified payments + collected COD)</div><div class="value"><?= e(money($c['sales'] ?? 0)) ?></div></div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat <?= (float) ($c['cod_outstanding'] ?? 0) > 0 ? 'stat-alert' : '' ?>"><div class="label">COD still to collect</div><div class="value"><?= e(money($c['cod_outstanding'] ?? 0)) ?></div></div>
    </div>
    <?php foreach ($stats as [$label, $value, $alert]): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat <?= $alert ? 'stat-alert' : '' ?>"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <section class="admin-card h-100" aria-labelledby="low-stock">
            <div class="admin-card-head"><h2 id="low-stock">Low stock</h2><a class="small" href="<?= e(path('/admin/inventory')) ?>">Manage inventory</a></div>
            <?php if (!$lowStock): ?>
                <div class="admin-card-body text-muted">Every active item is above its low-stock level.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-admin">
                        <thead><tr><th>Product</th><th>Variant</th><th class="text-end">In stock</th><th class="text-end">Alert at</th></tr></thead>
                        <tbody>
                        <?php foreach ($lowStock as $row): ?>
                            <tr>
                                <td><?= e($row['name']) ?></td>
                                <td><?= e($row['variant']) ?></td>
                                <td class="text-end <?= (int) $row['quantity_available'] === 0 ? 'text-danger fw-bold' : '' ?>"><?= e($row['quantity_available']) ?></td>
                                <td class="text-end"><?= e($row['low_stock_threshold']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="admin-card h-100" aria-labelledby="best">
            <div class="admin-card-head"><h2 id="best">Bestsellers</h2></div>
            <?php if (!$bestsellers): ?>
                <div class="admin-card-body text-muted">No orders yet. Bestsellers appear after the first confirmed orders.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-admin">
                        <thead><tr><th>Product</th><th class="text-end">Units</th><th class="text-end">Revenue</th></tr></thead>
                        <tbody>
                        <?php foreach ($bestsellers as $row): ?>
                            <tr><td><?= e($row['product_name']) ?></td><td class="text-end"><?= e($row['qty']) ?></td><td class="text-end"><?= e(money($row['revenue'])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
