<?php
use App\Core\Env;

return [
    'razorpay' => [
        'mode'           => Env::get('RAZORPAY_MODE', 'test'),
        'key_id'         => (string) Env::get('RAZORPAY_KEY_ID', ''),
        'key_secret'     => (string) Env::get('RAZORPAY_KEY_SECRET', ''),
        'webhook_secret' => (string) Env::get('RAZORPAY_WEBHOOK_SECRET', ''),
    ],
    'hold_minutes' => (int) Env::get('ONLINE_PAYMENT_HOLD_MINUTES', 30),
];
