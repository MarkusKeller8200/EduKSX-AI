<?php

// Leerlauf und absolute Dauer steuert SessionTimeout aus eduksx/core (AN5); hier nur die Obergrenze der Ablage.
return [
    'driver' => env('SESSION_DRIVER', 'database'),
    'lifetime' => (int) env('SESSION_LIFETIME', 480),
    'expire_on_close' => false,
    'encrypt' => true,
    'cookie' => env('SESSION_COOKIE', 'eduksx-ai-session'),
    'secure' => env('SESSION_SECURE_COOKIE', false),
    'http_only' => true,
    'same_site' => 'lax',
];
