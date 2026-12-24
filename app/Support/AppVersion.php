<?php

namespace App\Support;

/** Version aus der Datei VERSION bzw. EDUKSX_VERSION und Stufe nach dem Core-Schema (dev, beta, rc, stabil). */
final class AppVersion
{
    public static function version(): string
    {
        $configured = trim((string) config('eduksx.version'));

        return $configured !== '' ? $configured : trim((string) @file_get_contents(base_path('VERSION')));
    }

    public static function stage(): string
    {
        $version = self::version();

        return match (true) {
            str_contains($version, '-beta') => 'beta',
            str_contains($version, '-rc') => 'rc',
            // vor der ersten freigegebenen Version immer Entwicklung
            str_starts_with($version, '0.'), str_contains($version, '-dev') => 'dev',
            default => 'stabil',
        };
    }

    /** Kurzer Commit des Images; leer, wenn unbekannt. */
    public static function build(): ?string
    {
        $build = strtolower(trim((string) config('ai.footer.build')));

        return preg_match('/^[0-9a-f]{7,40}$/', $build) === 1 ? substr($build, 0, 7) : null;
    }
}
