<?php

// Nur Abweichungen von den Vorgaben des Frameworks
return [
    /* Reverse Proxys, deren Kopfzeilen gelten; Vorgabe: private Netze */
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1'))))),

    'name' => env('APP_NAME', 'EduKSX-AI'),
    'timezone' => 'UTC',
    'locale' => env('APP_LOCALE', 'de'),
    'fallback_locale' => 'de',
    'faker_locale' => 'de_CH',
];
