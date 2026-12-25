<?php

namespace App\Transcription;

use App\Access\AccountRestrictions;
use App\Chat\UsageLimits;
use App\Gateway\ChatClient;
use App\Gateway\Gateway;
use App\Gateway\GatewayException;
use App\Jobs\TranscribeRecording;
use App\Models\Transcription;
use App\Models\UsageEvent;
use App\Support\EncryptedFiles;
use App\Support\Organization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Aufnahme in Text umwandeln (AI-F-23). Die Aufnahme bleibt nur, bis der Text vorliegt oder feststeht, dass keiner
 * entsteht; hängt der Auftrag, löscht sie der stündliche Lauf vor Ablauf von 24 Stunden.
 */
final class Transcriber
{
    /** Tage bis zum Löschen des Textes */
    public const RETENTION_DAYS = 30;

    /** Der Lauf ist stündlich: Mit 22 Stunden ist auch nach einem ausgefallenen Lauf vor 24 Stunden gelöscht. */
    private const RECORDING_HOURS = 22;

    /** Datei-Endung => gemeldete Typen; Videos sind ausgeschlossen, sie enthalten mehr, als die Umwandlung braucht */
    public const TYPES = [
        'mp3' => ['audio/mpeg', 'audio/mp3', 'application/octet-stream'],
        'm4a' => ['audio/mp4', 'audio/x-m4a', 'video/mp4', 'audio/aac'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'ogg' => ['audio/ogg', 'application/ogg'],
        'webm' => ['audio/webm', 'video/webm'],
        'flac' => ['audio/flac', 'audio/x-flac'],
    ];

    public function __construct(private readonly Gateway $gateway, private readonly ChatClient $client) {}

    public function run(string $id): void
    {
        $entry = Transcription::query()->with('user')->find($id);
        // eingeschränktes Konto: nichts bearbeiten, auch nicht löschen (DB-Standard B13)
        if ($entry === null || $entry->storage_key === null || ! in_array($entry->status, ['pending', 'running'], true) || AccountRestrictions::applies($entry->user)) {
            return;
        }
        $route = $this->gateway->transcription($entry->user, $entry->protection_level);
        if ($route === null) {
            self::fail($entry, 'Für diese Schutzstufe ist kein Modell mehr freigegeben.');

            return;
        }
        // Die Teilnehmenden haben für einen bestimmten Ort eingewilligt
        if ($entry->isMeeting() && ($route->inference_endpoint_id !== $entry->inference_endpoint_id || $route->endpoint->label() !== $entry->endpoint_label)) {
            self::fail($entry, 'Der Betriebsort hat seit dem Hochladen gewechselt. Informieren Sie die Teilnehmenden neu, bevor Sie die Aufnahme nochmals hochladen.');

            return;
        }
        self::set($entry, ['status' => 'running', 'model_id' => $route->model_id, 'model_label' => $route->model->name, 'inference_endpoint_id' => $route->inference_endpoint_id, 'endpoint_label' => $route->endpoint->label()]);
        $started = hrtime(true);
        $extension = collect(self::TYPES)->keys()->first(fn (string $e): bool => in_array($entry->mime_type, self::TYPES[$e], true)) ?? 'mp3';
        try {
            $text = trim($this->client->transcribe($route, EncryptedFiles::read($entry->storage_key), $extension, $entry->mime_type));
        } catch (GatewayException $e) {
            UsageEvent::record($entry->protection_level, 'error', $route->model_id, $route->inference_endpoint_id, duration: intdiv(hrtime(true) - $started, 1_000_000));
            throw $e;
        }
        $tokens = (int) ceil(mb_strlen($text) / 3);
        UsageEvent::record($entry->protection_level, 'ok', $route->model_id, $route->inference_endpoint_id, output: $tokens, duration: intdiv(hrtime(true) - $started, 1_000_000));
        UsageLimits::record($entry->user, $tokens);
        if ($text === '') {
            self::fail($entry, 'In der Aufnahme wurde keine Sprache erkannt.');

            return;
        }
        // inzwischen gelöscht: Der Text wird verworfen
        if (self::set($entry, ['status' => 'done', 'content' => $text, 'completed_at' => now()])) {
            self::dropRecording($entry);
        }
    }

    public static function fail(Transcription $entry, string $message): void
    {
        self::set($entry, ['status' => 'failed', 'failure_message' => $message]);
        self::dropRecording($entry);
    }

    /**
     * Stündlich: liegen gebliebene Aufnahmen löschen.
     *
     * @param  list<string>  $restricted
     */
    public static function sweepRecordings(array $restricted): void
    {
        Transcription::query()->whereNotNull('storage_key')->where('created_at', '<', now()->subHours(self::RECORDING_HOURS))->whereNotIn('user_id', $restricted)
            ->eachById(fn (Transcription $t) => $t->status === 'done' ? self::dropRecording($t) : self::fail($t, 'Die Umwandlung wurde nicht rechtzeitig fertig, die Aufnahme ist gelöscht. Bitte laden Sie sie nochmals hoch.'));
        // Dateien ohne Eintrag, zum Beispiel nach einem Abbruch oder einer Rücksicherung
        $disk = Storage::disk('local');
        foreach ($disk->files('recordings/'.Organization::id()) as $file) {
            if ($disk->lastModified($file) < now()->subHours(self::RECORDING_HOURS)->getTimestamp() && ! Transcription::query()->where('storage_key', $file)->exists()) {
                $disk->delete($file);
            }
        }
    }

    /**
     * Texte nach Ablauf der Frist löschen. Der Eintrag bleibt ohne Text, solange es daraus begonnene Unterhaltungen gibt:
     * Nur so erreicht ein Widerruf auch sie.
     *
     * @param  list<string>  $restricted
     */
    public static function expire(array $restricted, bool $preview = false): int
    {
        $query = Transcription::query()->where('created_at', '<', self::expiryLimit())->whereNotIn('user_id', $restricted)
            ->where(fn ($q) => $q->where('status', '!=', 'expired')->orWhereDoesntHave('conversations'));
        $count = $query->count();
        if (! $preview) {
            $query->eachById(function (Transcription $t): void {
                if ($t->conversations()->exists()) {
                    self::dropRecording($t);
                    self::set($t, ['status' => 'expired', 'content' => null]);
                } else {
                    $t->delete();
                }
            });
        }

        return $count;
    }

    public static function dispatch(Transcription $entry): void
    {
        TranscribeRecording::dispatch($entry->organization_id, $entry->id);
    }

    private static function expiryLimit(): Carbon
    {
        return now()->subDays(self::RETENTION_DAYS);
    }

    private static function dropRecording(Transcription $entry): void
    {
        if ($entry->storage_key !== null) {
            EncryptedFiles::delete($entry->storage_key);
            self::set($entry, ['storage_key' => null]);
        }
    }

    /**
     * Ohne Prüfung des Bearbeitungsstands: Es schreibt nur der Hintergrund.
     *
     * @param  array<string, mixed>  $values
     */
    private static function set(Transcription $entry, array $values): bool
    {
        $entry->fill($values);
        $dirty = array_intersect_key($entry->getAttributes(), $values);
        $found = Transcription::query()->whereKey($entry->id)->toBase()->update($dirty + ['updated_at' => now()]) > 0;
        $entry->syncOriginal();

        return $found;
    }
}
