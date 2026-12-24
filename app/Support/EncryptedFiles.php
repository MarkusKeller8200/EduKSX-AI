<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Dateiablage für Anhänge und Wissen: Der Inhalt wird vor dem Ablegen mit APP_KEY verschlüsselt (AI-NF-04). */
final class EncryptedFiles
{
    public static function store(string $area, string $contents): string
    {
        $key = $area.'/'.Organization::id().'/'.Str::uuid7();
        Storage::disk('local')->put($key, Crypt::encryptString($contents));

        return $key;
    }

    public static function read(string $key): string
    {
        return Crypt::decryptString((string) Storage::disk('local')->get($key));
    }

    public static function delete(string $key): void
    {
        Storage::disk('local')->delete($key);
    }

    /** Prüfwert gegen doppelte Dateien; mit Schlüssel, damit sich bekannte Dateien nicht über den Wert erraten lassen. */
    public static function hash(string $contents): string
    {
        return hash_hmac('sha256', $contents, (string) config('app.key'));
    }
}
