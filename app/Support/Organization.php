<?php

namespace App\Support;

/** Organisation der Instanz (Betriebsart isoliert). `run()` wechselt sie für Tests und Aufträge. */
final class Organization
{
    private static ?string $current = null;

    public static function id(): string
    {
        return self::$current ?? strtolower((string) config('ai.organization_id'));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $id, callable $callback): mixed
    {
        $previous = self::$current;
        self::$current = strtolower($id);
        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }
}
