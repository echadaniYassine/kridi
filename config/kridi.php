<?php

return [
    // WhatsApp number shops use to renew their subscription (digits, e.g. 2126XXXXXXXX). Empty = no button.
    'support_phone' => env('KRIDI_SUPPORT_PHONE', ''),

    // the platform admin account created by the seeder (AdminSeeder)
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),

    // IP addresses of the host's proxy (comma separated, or * if the host is the only way in).
    // Without it the admin page may show the proxy's address instead of the visitor's.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
