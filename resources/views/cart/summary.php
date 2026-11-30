<?php
/** @var array $quote  Pricing::quote() result  @var bool $showCod optional */
$rows = [];
?>
<dl class="summary">
    <div><dt>Subtotal</dt><dd><?= e(money(from_paise($quote['subtotal']))) ?></dd></div>
    <?php if ($quote['discount'] > 0): ?>
        <div class="text-success"><dt>Coupon <?= e($quote['coupon']['code'] ?? '') ?></dt><dd>−<?= e(money(from_paise($quote['discount']))) ?></dd></div>
    <?php endif; ?>
    <div>
        <dt>Delivery<?= $quote['delivery_estimated'] ? ' <small class="text-muted">(estimate)</small>' : '' ?></dt>
        <dd><?= $quote['delivery_fee'] === 0 ? '<span class="text-success">Free</span>' : e(money(from_paise($quote['delivery_fee']))) ?></dd>
    </div>
    <?php if (!empty($quote['cod_fee'])): ?>
        <div><dt>Cash on delivery fee</dt><dd><?= e(money(from_paise($quote['cod_fee']))) ?></dd></div>
    <?php endif; ?>
    <?php if (!$quote['tax_inclusive'] && $quote['tax'] > 0): ?>
        <div><dt>Tax</dt><dd><?= e(money(from_paise($quote['tax']))) ?></dd></div>
    <?php endif; ?>
    <div class="summary-total"><dt>Total payable</dt><dd><?= e(money(from_paise($quote['grand']))) ?></dd></div>
</dl>
<?php if ($quote['tax_inclusive'] && $quote['tax'] > 0): ?>
    <p class="small text-muted mb-0">Includes <?= e(money(from_paise($quote['tax']))) ?> tax.</p>
<?php endif; ?>
