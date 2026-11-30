<?php $logo = setting('logo_path'); ?>
<?php if ($logo !== ''): ?>
    <img src="<?= e(image_url($logo)) ?>" alt="" width="120" height="40">
<?php else: ?>
    <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true">
        <circle cx="20" cy="20" r="20" fill="#0f7c80"/>
        <path d="M8 21c4-6 10-8 16-6l6-4v18l-6-4c-6 2-12 0-16-4z" fill="#f7fbfb"/>
        <circle cx="13.5" cy="19.5" r="1.4" fill="#0e3b4a"/>
        <path d="M6 30c3 2 6 2 9 0s6-2 9 0 6 2 9 0" stroke="#ee7b22" stroke-width="2" fill="none" stroke-linecap="round"/>
    </svg>
<?php endif; ?>
<span><?= e(setting('business_name')) ?></span>
