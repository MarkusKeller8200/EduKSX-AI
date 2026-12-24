<?php

namespace App\Access;

use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\KnowledgeCollection;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageSource;
use App\Models\ModelPreference;
use App\Models\Transcription;
use App\Models\User;
use App\Support\EncryptedFiles;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * «Meine Daten» (#16): alle Daten der Person als ZIP, lesbar als Markdown und vollständig als JSON. Passwort, Geheimnisse
 * des zweiten Faktors und Namen anderer Personen kommen nicht hinein.
 */
final class DataExport
{
    /** Ab dieser Menge schreibt das Archiv auf die Platte, statt weiter Speicher zu belegen. */
    private const BATCH_BYTES = 20 * 1024 * 1024;

    private const README = <<<'TXT'
        Ihre Daten aus EduKSX-AI

        angaben.json            Konto, Einstellungen, eigene Assistenten und Sammlungen, Nutzung, Protokoll
        unterhaltungen/*.md     Ihre Unterhaltungen zum Lesen
        unterhaltungen/*.json   dieselben Unterhaltungen vollständig, für andere Programme
        transkriptionen/        Texte Ihrer Transkriptionen und Aufnahmen, die noch nicht umgewandelt sind
        anhaenge/               Dateien, die Sie im Chat angehängt haben
        wissen/                 Dateien Ihrer Wissenssammlungen, auch solche, die andere dort abgelegt haben

        Nicht enthalten: Passwort und Geheimnisse der Anmeldung, die Historie der Änderungen an Ihrem Konto, Geschäftsnummer
        und Termin einer eingeschränkten Bearbeitung und Kopien in Sicherungen. Auskunft dazu gibt die Datenschutzstelle Ihrer Schule.

        Die Dateien sind nicht verschlüsselt. Bewahren Sie sie geschützt auf und löschen Sie sie, wenn Sie sie nicht mehr
        brauchen.
        TXT;

    private int $pending = 0;

    private function __construct(private readonly ZipArchive $zip, private readonly string $path) {}

    /**
     * @return resource Archiv zum Lesen; die Datei ist schon entfernt und verschwindet auch bei einem Abbruch
     */
    public static function create(User $user)
    {
        // Nur kurz im Klartext auf der Platte: eigener Ordner, nur für diesen Prozess lesbar
        $folder = self::folder();
        if ((! is_dir($folder) && ! @mkdir($folder, 0700) && ! is_dir($folder)) || ! @chmod($folder, 0700)) {
            throw new RuntimeException('Der Ordner für den Export liess sich nicht anlegen.');
        }
        self::sweepLeftovers();
        $path = (string) tempnam($folder, 'zip');
        // läuft auch nach einem Zeitlimit oder Speicherfehler, `finally` nicht
        register_shutdown_function(self::sweep(...), $path.'*');
        try {
            $export = new self(new ZipArchive, $path);
            $export->open(ZipArchive::OVERWRITE);
            $export->write($user);
            $export->close();
            $file = fopen($path, 'rb');
        } finally {
            self::sweep($path.'*');
        }

        return $file !== false ? $file : throw new RuntimeException('Der Export liess sich nicht lesen.');
    }

    /** Reste nach einem harten Abbruch: vor jedem Export und stündlich. */
    public static function sweepLeftovers(): void
    {
        self::sweep(self::folder().'/*', now()->subHour()->getTimestamp());
    }

    private static function folder(): string
    {
        return sys_get_temp_dir().'/eduksx-ai-export';
    }

    private static function sweep(string $pattern, ?int $before = null): void
    {
        foreach (glob($pattern) ?: [] as $file) {
            if ($before === null || (int) @filemtime($file) < $before) {
                @unlink($file);
            }
        }
    }

    private function write(User $user): void
    {
        $this->add('LIESMICH.txt', self::README);
        $this->addJson('angaben.json', $this->account($user));
        Conversation::query()->where('user_id', $user->id)->with(['assistant', 'model', 'collections', 'transcription'])->lazyById(50)
            ->each(fn (Conversation $c) => $this->conversation($c));
        Transcription::query()->where('user_id', $user->id)->lazyById(50)->each(fn (Transcription $t) => $this->transcription($t));
        foreach (MessageAttachment::query()->where('user_id', $user->id)->lazyById(50) as $attachment) {
            $this->addFile('anhaenge', $attachment->id, $attachment->file_name, $attachment->storage_key);
        }
        foreach (KnowledgeCollection::query()->where('owner_id', $user->id)->with('files')->lazyById(20) as $collection) {
            foreach ($collection->files as $file) {
                $this->addFile('wissen', $file->id, $file->file_name, $file->storage_key);
            }
        }
    }

    /** @return array<string, mixed> */
    private function account(User $user): array
    {
        return [
            'erstellt_am' => now()->toIso8601ZuluString(),
            'konto' => [
                'id' => $user->id, 'name' => $user->name, 'e_mail' => $user->email, 'rolle' => $user->role->name, 'gruppen' => $user->groups->pluck('name')->all(),
                'angelegt_am' => Carbon::parse($user->getAttribute('created_at'))->toIso8601ZuluString(), 'zuletzt_aktiv_am' => $user->last_active_on?->toDateString(),
                'plattform_id' => $user->platform_id, 'passwort_gesetzt' => $user->password !== null, 'authenticator_app' => $user->hasTwoFactor(),
                'bearbeitung_eingeschraenkt' => AccountRestrictions::applies($user),
            ],
            'passkeys' => array_map(fn (array $p): array => ['bezeichnung' => $p['label'], 'eingerichtet_am' => $p['created_on']], Passkeys::forOwner($user->id)),
            'sitzungen' => DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(['ip_address', 'user_agent', 'last_activity'])
                ->map(fn (object $s): array => ['ip_adresse' => $s->ip_address, 'browser' => $s->user_agent, 'letzte_aktivitaet' => Carbon::createFromTimestamp($s->last_activity)->toIso8601ZuluString()])->all(),
            'verknuepfte_anmeldungen' => DB::table('identity_links')->where('account_id', $user->id)->orderBy('linked_at')->get(['issuer', 'subject', 'linked_at'])
                ->map(fn (object $l): array => ['anbieter' => $l->issuer, 'kennung' => $l->subject, 'verknuepft_am' => Carbon::parse($l->linked_at)->toIso8601ZuluString()])->all(),
            'favoriten' => DB::table('favorites')->join('assistants', 'assistants.id', '=', 'favorites.assistant_id')->where('favorites.user_id', $user->id)->orderBy('assistants.name')->pluck('assistants.name')->all(),
            'modelle' => ModelPreference::query()->where('user_id', $user->id)->join('models', 'models.id', '=', 'model_preferences.model_id')->orderBy('favorite_position')->toBase()
                ->get(['models.name', 'favorite_position', 'is_default'])->map(fn (object $m): array => ['modell' => $m->name, 'favorit' => $m->favorite_position, 'standard' => $m->is_default])->all(),
            'assistenten' => Assistant::query()->where('owner_id', $user->id)->with('model')->orderBy('name')->get()->map(fn (Assistant $a): array => [
                'name' => $a->name, 'beschreibung' => $a->description, 'anweisungen' => $a->instructions, 'gespraechsanfaenge' => $a->starters,
                'modell' => $a->model?->name, 'schutzstufe' => $a->protection_level->label(), 'freigabe' => $a->sharing_scope,
            ])->all(),
            'sammlungen' => KnowledgeCollection::query()->where('owner_id', $user->id)->with('files')->orderBy('name')->get()->map(fn (KnowledgeCollection $c): array => [
                'name' => $c->name, 'beschreibung' => $c->description, 'schutzstufe' => $c->protection_level->label(), 'freigabe' => $c->sharing_scope,
                'dateien' => $c->files->map(fn ($f): string => self::name($f->id, $f->file_name))->all(),
            ])->all(),
            'nutzung' => DB::table('usage_counters')->where('user_id', $user->id)->orderBy('period_started_at')->get(['period_started_at', 'tokens'])
                ->map(fn (object $u): array => ['ab' => Carbon::parse($u->period_started_at)->toIso8601ZuluString(), 'tokens' => (int) $u->tokens])->all(),
            // nur was und wann; wer sonst beteiligt war, sind Angaben über andere
            'protokoll' => DB::table(SecurityLog::table())->where('organization_id', $user->organization_id)
                ->where(fn ($q) => $q->where('actor_id', $user->id)->orWhereRaw("details->>'user_id' = ?", [$user->id])->orWhere('erasable_value', AccountRestrictions::RESOURCE.'/'.$user->id))
                ->orderBy('id')->get(['occurred_at', 'action', 'result'])
                ->map(fn (object $e): array => ['am' => Carbon::parse($e->occurred_at)->toIso8601ZuluString(), 'vorgang' => $e->action, 'ergebnis' => $e->result])->all(),
        ];
    }

    private function conversation(Conversation $conversation): void
    {
        $name = 'unterhaltungen/'.$conversation->last_activity_at->toDateString().'-'.self::slug($conversation->title).'-'.substr($conversation->id, -8);
        $messages = $conversation->messages()->with(['attachments', 'sources'])->get();
        $this->addJson("{$name}.json", [
            'id' => $conversation->id, 'titel' => $conversation->title, 'schutzstufe' => $conversation->protection_level->label(), 'letzte_aenderung' => $conversation->last_activity_at->toIso8601ZuluString(),
            'angeheftet' => $conversation->is_pinned, 'websuche' => $conversation->web_search, 'assistent' => $conversation->assistant?->name, 'modell' => $conversation->model?->name,
            'transkription' => $conversation->transcription?->title, 'zweck' => $conversation->model_purpose?->value, 'sammlungen' => $conversation->collections->pluck('name')->all(),
            'nachrichten' => $messages->map(fn (Message $m): array => [
                'von' => $m->author_role === 'user' ? 'ich' : 'modell', 'am' => $m->created_at->toIso8601ZuluString(), 'inhalt' => $m->content,
                'modell' => $m->model_label, 'betriebsort' => $m->endpoint_label, 'werkzeuge' => $m->tools_used, 'tokens_eingabe' => $m->input_tokens, 'tokens_antwort' => $m->output_tokens,
                'dauer_ms' => $m->duration_ms, 'ende' => $m->finish_reason, 'rueckmeldung' => $m->feedback, 'grund' => $m->feedback_reason, 'bemerkung' => $m->feedback_comment,
                'anhaenge' => $m->attachments->map(fn (MessageAttachment $a): string => self::name($a->id, $a->file_name))->all(),
                'quellen' => $m->sources->map(fn (MessageSource $s): array => ['nummer' => $s->position, 'titel' => $s->title, 'stelle' => $s->location_label, 'adresse' => $s->url])->all(),
            ])->all(),
        ]);
        $text = $messages->map(fn (Message $m): string => '## '.($m->author_role === 'user' ? 'Ich' : ($m->model_label ?? 'Modell')).', '.$m->created_at->copy()->setTimezone('Europe/Zurich')->format('d.m.Y H.i')."\n\n".$m->content)->implode("\n\n");
        $this->add("{$name}.md", "# {$conversation->title}\n\n{$text}\n");
    }

    private function transcription(Transcription $entry): void
    {
        $this->addJson('transkriptionen/'.self::name($entry->id, $entry->title).'.json', [
            'id' => $entry->id, 'titel' => $entry->title, 'art' => $entry->isMeeting() ? 'sitzung' : 'diktat', 'ueber_einzelne_personen' => $entry->concerns_individuals,
            'schutzstufe' => $entry->protection_level->label(), 'status' => $entry->status, 'hochgeladen_am' => $entry->created_at->toIso8601ZuluString(),
            'einwilligung_bestaetigt_am' => $entry->consent_confirmed_at?->toIso8601ZuluString(), 'version_informationstext' => $entry->consent_text_version,
            'modell' => $entry->model_label, 'betriebsort' => $entry->endpoint_label, 'text' => $entry->content,
        ]);
        if ($entry->storage_key !== null) {
            $this->addFile('transkriptionen', $entry->id, $entry->title.'.audio', $entry->storage_key);
        }
    }

    private function addFile(string $folder, string $id, string $name, string $key): void
    {
        try {
            $contents = EncryptedFiles::read($key);
        } catch (\Throwable $e) {
            report($e);   // eine fehlende Datei verhindert die Auskunft über alles andere nicht
            $this->add("{$folder}/".self::name($id, $name).'.fehlt.txt', 'Diese Datei liess sich nicht lesen. Bitte wenden Sie sich an die Administration.');

            return;
        }
        $this->add("{$folder}/".self::name($id, $name), $contents);
    }

    /** @param array<string, mixed> $data */
    private function addJson(string $name, array $data): void
    {
        $this->add($name, (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function add(string $name, string $contents): void
    {
        $this->zip->addFromString($name, $contents);
        $this->pending += strlen($contents);
        if ($this->pending >= self::BATCH_BYTES) {
            $this->close();
            $this->open();
        }
    }

    private function open(int $flags = 0): void
    {
        if ($this->zip->open($this->path, $flags) !== true) {
            throw new RuntimeException('Der Export liess sich nicht anlegen.');
        }
        $this->pending = 0;
    }

    private function close(): void
    {
        if (! $this->zip->close()) {
            throw new RuntimeException('Der Export liess sich nicht schreiben.');
        }
    }

    /** Eindeutiger Dateiname ohne Pfad; die Kennung steht vorn, die Endung bleibt. */
    private static function name(string $id, string $name): string
    {
        $safe = trim(preg_replace(['/[^\pL\pN._ -]+/u', '/\.{2,}/'], ['_', '.'], $name) ?? '', ' .');

        return substr($id, -8).'-'.($safe !== '' ? mb_substr($safe, -100) : 'datei');
    }

    private static function slug(string $title): string
    {
        return Str::limit(Str::slug($title, '-', 'de'), 40, '') ?: 'unterhaltung';
    }
}
