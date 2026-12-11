<?php

return [
    'directorio_credenciales' => env('BEPAY_CREDENTIALS_PATH', base_path('storage/app/private/bepay')),
    'hosts_checkout' => array_filter(array_map('trim', explode(',', (string) env('BEPAY_CHECKOUT_HOSTS', '')))),
];
