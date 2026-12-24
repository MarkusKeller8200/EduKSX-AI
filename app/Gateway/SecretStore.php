<?php

namespace App\Gateway;

/**
 * Zugangsschlüssel der Betriebsorte und Werkzeuge (AI-NF-07): In der Datenbank steht nur ein Verweis wie `INFOMANIAK`.
 * Der Schlüssel kommt aus AI_SECRET_INFOMANIAK oder der Datei aus AI_SECRET_INFOMANIAK_FILE (Docker Secret). Der feste
 * Vorsatz verhindert, dass ein Verweis andere Geheimnisse der Umgebung liest und an eine fremde Adresse sendet.
 */
final class SecretStore
{
    public const PATTERN = '/^[A-Z][A-Z0-9_]{1,59}$/';

    public static function get(?string $reference): ?string
    {
        if ($reference === null || $reference === '') {
            return null;
        }
        if (preg_match(self::PATTERN, $reference) !== 1) {
            throw new GatewayException('Verweis auf den Zugangsschlüssel ist ungültig.');
        }
        $file = getenv('AI_SECRET_'.$reference.'_FILE');
        $value = is_string($file) && $file !== '' && is_readable($file) ? file_get_contents($file) : getenv('AI_SECRET_'.$reference);
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            throw new GatewayException("Zugangsschlüssel AI_SECRET_{$reference} ist auf dem Server nicht gesetzt.");
        }

        return $value;
    }

    public static function exists(?string $reference): bool
    {
        try {
            return self::get($reference) !== null;
        } catch (GatewayException) {
            return false;
        }
    }
}
