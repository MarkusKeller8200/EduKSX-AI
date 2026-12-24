<?php

namespace App\Support;

use RuntimeException;

/** Vorführung mit erfundenen Daten: Demo-Konten ohne Passwort und simuliertes Modell. Nie ausserhalb von local/testing. */
final class Demo
{
    public static function enabled(): bool
    {
        return (bool) config('ai.demo') && app()->environment(['local', 'testing']);
    }

    public static function assertAllowed(): void
    {
        if (config('ai.demo') && ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('AI_DEMO=true ist nur mit APP_ENV=local erlaubt: Demo-Konten haben kein Passwort.');
        }
    }
}
