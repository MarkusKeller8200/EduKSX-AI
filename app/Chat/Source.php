<?php

namespace App\Chat;

/** Fundstelle für eine Antwort: Abschnitt einer Wissenssammlung oder Treffer der Websuche. */
final readonly class Source
{
    public function __construct(
        public string $title,
        public string $content,
        public ?string $location = null,
        public ?string $url = null,
        public ?string $chunkId = null,
    ) {}
}
