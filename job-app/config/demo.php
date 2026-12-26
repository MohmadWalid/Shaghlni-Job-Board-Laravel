<?php

/*
|--------------------------------------------------------------------------
| Demo Credentials
|--------------------------------------------------------------------------
|
| Pre-seeded accounts shown on the login page so visitors can try the
| platform. Kept in config (not hard-coded in Blade) so each environment
| can change or hide them: set DEMO_CREDENTIALS_ENABLED=false to remove
| the panel entirely, e.g. once the site is used by real people.
|
*/

return [

    'enabled' => (bool) env('DEMO_CREDENTIALS_ENABLED', true),

    'accounts' => [
        [
            'role' => 'Job Seeker',
            'email' => env('DEMO_SEEKER_EMAIL', 'idietrich@example.com'),
            'password' => env('DEMO_SEEKER_PASSWORD', '12345678'),
        ],
    ],

];
