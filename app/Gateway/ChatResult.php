<?php

namespace App\Gateway;

/** Ergebnis eines Aufrufs: Text, gewünschte Werkzeuge und Verbrauch. */
final class ChatResult
{
    public string $content = '';

    /** @var array<int, array{id: string, name: string, arguments: string}> */
    public array $toolCalls = [];

    public ?int $inputTokens = null;

    public ?int $outputTokens = null;

    /** complete, length, stopped */
    public string $finish = 'complete';
}
