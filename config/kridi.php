<?php

return [
    // WhatsApp number shops use to renew their subscription (digits, e.g. 2126XXXXXXXX). Empty = no button.
    'support_phone' => env('KRIDI_SUPPORT_PHONE', ''),

    // IP addresses of the host's proxy (comma separated, or * if the host is the only way in).
    // Without it the admin page may show the proxy's address instead of the visitor's.
    'trusted_proxies' => env('TRUSTED_PROXIES'),
];
