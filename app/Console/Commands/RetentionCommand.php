<?php

namespace App\Console\Commands;

use App\Access\AccountRestrictions;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\EndpointCheck;
use App\Models\MessageAttachment;
use App\Models\UsageEvent;
use App\Transcription\Transcriber;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/** Löschfristen (AI-F-21, AI-NF-05): Unterhaltungen samt Anhängen, Transkriptionen, Anfragen, liegen gebliebene Anhänge, alte Messungen. */
class RetentionCommand extends Command
{
    protected $signature = 'ai:loeschfristen {--vorschau : nur zählen, nichts löschen}';

    protected $description = 'Daten nach Ablauf der Aufbewahrungsfrist löschen';

    public function handle(): int
    {
        $limit = now()->subDays(AiSetting::current()->retention_days);
        $restricted = AccountRestrictions::ids();   // eingeschränkt heisst auch: nicht löschen (DB-Standard B13)
        $conversations = Conversation::query()->whereNotIn('user_id', $restricted)->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('is_pinned', false)->where('last_activity_at', '<', $limit))
            ->orWhere(fn (Builder $q) => $q->where('is_pinned', true)->where('last_activity_at', '<', now()->subDays(Conversation::PINNED_DAYS))));
        $usage = UsageEvent::query()->where('occurred_at', '<', $limit);
        $orphans = MessageAttachment::query()->whereNull('message_id')->where('created_at', '<', now()->subDay())->whereNotIn('user_id', $restricted);
        $checks = EndpointCheck::query()->where('checked_at', '<', now()->subDays(30));
        $transcriptions = Transcriber::expire($restricted, (bool) $this->option('vorschau'));
        $this->line("Transkriptionen: {$transcriptions}, Unterhaltungen: {$conversations->count()}, Anfragen: {$usage->count()}, nicht gesendete Anhänge: {$orphans->count()}, Messungen: {$checks->count()}");
        if ($this->option('vorschau')) {
            return self::SUCCESS;
        }
        // einzeln, damit die Dateien der Anhänge mitgehen
        $conversations->eachById(fn (Conversation $c) => $c->delete());
        $orphans->eachById(fn (MessageAttachment $a) => $a->delete());
        $usage->toBase()->delete();
        $checks->toBase()->delete();
        $this->info('Gelöscht.');

        return self::SUCCESS;
    }
}
