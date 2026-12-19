<?php

/*
|--------------------------------------------------------------------------
| Demo Credentials
|--------------------------------------------------------------------------
|
| Pre-seeded accounts shown on the admin login page so visitors can try the
| back office. Kept in config (not hard-coded in Blade) so each environment
| can change or hide them: set DEMO_CREDENTIALS_ENABLED=false to remove
| the panel entirely, e.g. once the site is used by real people.
|
*/

return [

    'enabled' => (bool) env('DEMO_CREDENTIALS_ENABLED', true),

    'accounts' => [
        [
            'role' => 'Admin',
            'email' => env('DEMO_ADMIN_EMAIL', 'admin@admin.com'),
            'password' => env('DEMO_ADMIN_PASSWORD', '12345678'),
        ],
        [
            'role' => 'Company Owner',
            'email' => env('DEMO_OWNER_EMAIL', 'darian35@example.net'),
            'password' => env('DEMO_OWNER_PASSWORD', '12345678'),
        ],
    ],

];
