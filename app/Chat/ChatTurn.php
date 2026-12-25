<?php

namespace App\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ModelDeployment;

/** Geprüfte Anfrage: Betriebsort und gefundene Abschnitte stehen fest, die Frage ist gespeichert. */
final readonly class ChatTurn
{
    /** @param list<Source> $knowledge */
    public function __construct(
        public Conversation $conversation,
        public Message $question,
        public ModelDeployment $deployment,
        public bool $personalDataHint,
        public array $knowledge,
    ) {}
}
