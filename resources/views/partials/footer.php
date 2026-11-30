<?php
$social = array_filter([
    'Instagram' => setting('social_instagram'),
    'Facebook'  => setting('social_facebook'),
    'WhatsApp'  => setting('social_whatsapp'),
]);
$fssai = setting('fssai_license');
$phone = setting('contact_phone');
?>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand mb-2"><?= e(setting('business_name')) ?></div>
                <p class="mb-3"><?= e(setting('tagline')) ?></p>
                <address class="mb-0">
                    <?= nl2br(e(setting('business_address'))) ?><br>
                    <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>"><?= e($phone) ?></a><br>
                    <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
                </address>
            </div>
            <div class="col-6 col-lg-2">
                <h2>Shop</h2>
                <ul>
                    <li><a href="<?= e(path('/category/fresh-seafood')) ?>">Fresh seafood</a></li>
                    <li><a href="<?= e(path('/category/homemade-pickles')) ?>">Homemade pickles</a></li>
                    <li><a href="<?= e(path('/category/cooking-ingredients')) ?>">Masalas & pastes</a></li>
                    <li><a href="<?= e(path('/category/ready-to-cook')) ?>">Ready to cook</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h2>Help</h2>
                <ul>
                    <li><a href="<?= e(path('/track-order')) ?>">Track your order</a></li>
                    <li><a href="<?= e(path('/contact')) ?>">Contact us</a></li>
                    <li><a href="<?= e(path('/about')) ?>">About us</a></li>
                    <li><a href="<?= e(path('/account')) ?>">My account</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h2>Policies</h2>
                <ul>
                    <li><a href="<?= e(path('/delivery-policy')) ?>">Delivery</a></li>
                    <li><a href="<?= e(path('/refund-policy')) ?>">Cancellation & refunds</a></li>
                    <li><a href="<?= e(path('/privacy-policy')) ?>">Privacy</a></li>
                    <li><a href="<?= e(path('/terms')) ?>">Terms</a></li>
                </ul>
            </div>
            <?php if ($social): ?>
            <div class="col-6 col-lg-2">
                <h2>Follow</h2>
                <ul>
                    <?php foreach ($social as $label => $link): ?>
                        <li><a href="<?= e($link) ?>" rel="noopener" target="_blank"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
        <div class="footer-legal d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(setting('business_name')) ?></span>
            <?php if ($fssai !== ''): ?><span>FSSAI Lic. No. <?= e($fssai) ?></span><?php endif; ?>
            <span>Secure online payments by Razorpay. Cash on delivery in selected areas.</span>
        </div>
    </div>
</footer>
