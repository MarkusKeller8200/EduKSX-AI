<?php

use EduKSX\Core\Logging\UseEduksxFormat;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\PsrLogMessageProcessor;

// Protokoll ohne Inhalte: Format und Maskierung aus eduksx/core (KONZEPT-PROTOKOLLIERUNG §6)
return [
    'default' => env('LOG_CHANNEL', 'daily'),
    'channels' => [
        'single' => ['driver' => 'single', 'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'info'), 'tap' => [UseEduksxFormat::class]],
        'daily' => ['driver' => 'daily', 'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'info'), 'days' => 14, 'tap' => [UseEduksxFormat::class]],
        'stderr' => [
            'driver' => 'monolog', 'level' => env('LOG_LEVEL', 'info'), 'handler' => StreamHandler::class,
            'handler_with' => ['stream' => 'php://stderr'], 'processors' => [PsrLogMessageProcessor::class], 'tap' => [UseEduksxFormat::class],
        ],
        'emergency' => ['path' => storage_path('logs/laravel.log')],
    ],
];
