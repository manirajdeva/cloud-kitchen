<?php
use App\Core\Env;

return [
    'name'     => Env::get('APP_NAME', 'NDS Saru’s Kitchen'),
    'env'      => Env::get('APP_ENV', 'production'),
    'debug'    => (bool) Env::get('APP_DEBUG', false),
    'url'      => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Kolkata'),
    'key'      => Env::get('APP_KEY', ''),
    'currency' => ['code' => 'INR', 'symbol' => '₹'],

    'session' => [
        'name'     => Env::get('SESSION_NAME', 'ck_session'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 120),
        'secure'   => (bool) Env::get('SESSION_SECURE_COOKIE', false),
    ],

    'log_level' => Env::get('LOG_LEVEL', 'info'),

    'per_page'  => 12,

    // Defaults used until an admin saves the value in Settings (site_settings table wins).
    'defaults' => [
        'business_name'          => 'NDS Saru’s Kitchen',
        'tagline'                => 'Fresh seafood & homemade pickles',
        'contact_phone'          => '+91 90000 00000',
        'contact_email'          => 'hello@example.com',
        'business_address'       => 'Demo address, Bengaluru, Karnataka',
        'logo_path'              => '',
        'fssai_license'          => '',
        'currency_symbol'        => '₹',
        'tax_inclusive'          => '1',
        'tax_rate_percent'       => '0',
        'delivery_fee'           => '49.00',
        'free_delivery_threshold'=> '999.00',
        'min_order_amount'       => '299.00',
        'cod_enabled'            => '1',
        'cod_fee'                => '0.00',
        'cod_max_order_amount'   => '3000.00',
        'delivery_slots_enabled' => '1',
        'same_day_cutoff_minutes'=> '120',
        'max_days_ahead'         => '3',
        'cancel_allowed_until'   => 'confirmed',
        'social_instagram'       => '',
        'social_facebook'        => '',
        'social_whatsapp'        => '',
        'policy_privacy'         => '',
        'policy_terms'           => '',
        'policy_refund'          => '',
        'policy_delivery'        => '',
        'about_content'          => '',
    ],
];
