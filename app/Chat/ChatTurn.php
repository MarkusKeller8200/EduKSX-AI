<?php

namespace App\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ModelDeployment;

/** Geprüfte Anfrage: Betriebsort steht fest, die Frage ist gespeichert. */
final readonly class ChatTurn
{
    public function __construct(
        public Conversation $conversation,
        public Message $question,
        public ModelDeployment $deployment,
        public bool $personalDataHint,
    ) {}
}
