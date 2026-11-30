<?php
$map = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
$messages = [];
foreach ($map as $key => $class) {
    if ($m = flash($key)) {
        $messages[] = [$class, $m];
    }
}
if (!$messages) return;
?>
<div class="container flash-stack pt-3">
    <?php foreach ($messages as [$class, $msg]): ?>
        <div class="alert alert-<?= e($class) ?> alert-dismissible fade show" role="<?= $class === 'danger' ? 'alert' : 'status' ?>">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endforeach; ?>
</div>
