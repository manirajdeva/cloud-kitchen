<?php
use App\Core\Env;

return [
    'driver'     => Env::get('MAIL_DRIVER', 'log'),
    'host'       => Env::get('MAIL_HOST', ''),
    'port'       => (int) Env::get('MAIL_PORT', 587),
    'username'   => (string) Env::get('MAIL_USERNAME', ''),
    'password'   => (string) Env::get('MAIL_PASSWORD', ''),
    'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
    'from'       => [
        'address' => Env::get('MAIL_FROM_ADDRESS', 'orders@example.com'),
        'name'    => Env::get('MAIL_FROM_NAME', 'NDS Saru’s Kitchen'),
    ],
    'sms_driver' => Env::get('SMS_DRIVER', 'none'),
];
