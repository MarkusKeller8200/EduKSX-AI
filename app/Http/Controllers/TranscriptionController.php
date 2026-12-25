<?php

namespace App\Http\Controllers;

use App\Chat\UsageLimits;
use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Models\Conversation;
use App\Models\InferenceEndpoint;
use App\Models\Transcription;
use App\Support\EncryptedFiles;
use App\Transcription\MeetingNotice;
use App\Transcription\Transcriber;
use EduKSX\Core\Problem\ProblemException;
use finfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seite «Transkription» (AI-F-23): eigene Diktate und Sitzungen in Text umwandeln. Alles gehört nur der Person selbst.
 * Lesen und löschen geht auch ohne das Recht, sonst liefe ein Widerruf ins Leere.
 */
class TranscriptionController extends Controller
{
    public function index(Request $request, Gateway $gateway): Response
    {
        $user = $this->user($request);
        $places = [];
        foreach (ProtectionLevel::cases() as $level) {
            $endpoint = $gateway->transcription($user, $level)?->endpoint;
            $places[$level->value] = $endpoint === null ? null : [
                'id' => $endpoint->id, 'label' => $endpoint->label(), 'place' => InferenceEndpoint::place($endpoint->endpoint_kind),
                'notice' => MeetingNotice::text($endpoint->label(), $endpoint->isInternal(), $level === ProtectionLevel::Sensitive),
            ];
        }

        return Inertia::render('transkription/index', [
            'transcriptions' => Transcription::query()->where('user_id', $user->id)->orderByDesc('created_at')->limit(200)->get()->map(self::summary(...))->all(),
            'mayUpload' => $user->can('transcriptions.write'),
            'mayConfidential' => $user->can('confidential_data.process'),
            'places' => $places,
            'confirmation' => MeetingNotice::CONFIRMATION, 'noticeVersion' => MeetingNotice::VERSION,
            'accept' => implode(',', array_map(fn (string $e): string => ".{$e}", array_keys(Transcriber::TYPES))),
            'maxBytes' => config('ai.limits.recording_bytes'), 'retentionDays' => Transcriber::RETENTION_DAYS,
        ]);
    }

    public function store(Request $request, Gateway $gateway): RedirectResponse
    {
        Gate::authorize('transcriptions.write');
        $user = $this->user($request);
        $meeting = $request->input('recording_kind') === 'meeting';
        $individuals = $meeting && $request->boolean('concerns_individuals');
        $data = $request->validate([
            'recording_kind' => ['required', 'in:dictation,meeting'],
            'concerns_individuals' => [Rule::requiredIf($meeting), 'nullable', 'boolean'],
            // Stimmen und Namen der Teilnehmenden sind Personendaten, darum gibt es Sitzungen nie als «öffentlich»
            'protection_level' => [Rule::requiredIf(! $individuals), 'nullable', $meeting ? 'in:internal,confidential,sensitive' : Rule::enum(ProtectionLevel::class)],
            'consent' => $meeting ? ['accepted'] : ['nullable'],
            'notice_version' => $meeting ? ['required', 'in:'.MeetingNotice::VERSION] : ['nullable'],
            'endpoint_id' => ['nullable', 'string'],
            'file' => ['required', 'file', 'max:'.intdiv((int) config('ai.limits.recording_bytes'), 1024)],
        ], [
            'recording_kind.required' => 'Wählen Sie, was Sie aufgenommen haben.', 'concerns_individuals.required' => 'Beantworten Sie, ob es um einzelne Personen geht.',
            'protection_level.required' => 'Wählen Sie die Schutzstufe.', 'protection_level.in' => 'Diese Schutzstufe gibt es für Sitzungen nicht.',
            'consent.accepted' => 'Ohne die Einwilligung aller Teilnehmenden darf die Aufnahme nicht umgewandelt werden.',
            'notice_version.*' => 'Der Informationstext hat sich geändert. Laden Sie die Seite neu.',
            'file.required' => 'Wählen Sie eine Aufnahme.', 'file.max' => 'Die Aufnahme ist zu gross.', 'file.uploaded' => 'Die Aufnahme ist zu gross oder wurde nicht vollständig übertragen.',
        ]);
        // Gespräche über einzelne Personen bleiben auf dem eigenen Server (Entscheid 24.12.2026 zu #18)
        $level = $individuals ? ProtectionLevel::Sensitive : ProtectionLevel::from($data['protection_level']);
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $mime = self::type($file) ?? throw ValidationException::withMessages(['file' => 'Dieses Format wird nicht unterstützt. Möglich sind: '.implode(', ', array_keys(Transcriber::TYPES)).'.']);
        // vor dem Speichern: Ohne zulässigen Ort bleibt die Aufnahme nicht liegen
        if ($level->needsConfidentialRight() && ! $user->can('confidential_data.process')) {
            throw ValidationException::withMessages(['protection_level' => 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.']);
        }
        $route = $gateway->transcription($user, $level)
            ?? throw ValidationException::withMessages(['protection_level' => "Für «{$level->label()}» ist kein Modell zur Transkription freigegeben. Fragen Sie die Administration."]);
        // Angezeigt und bestätigt wurde ein bestimmter Ort: An einen anderen geht die Aufnahme nicht
        if (($data['endpoint_id'] ?? null) !== $route->inference_endpoint_id) {
            throw ValidationException::withMessages(['endpoint_id' => 'Der Betriebsort hat gewechselt. Laden Sie die Seite neu und prüfen Sie den Informationstext.']);
        }
        try {
            UsageLimits::assertAvailable($user);
        } catch (ProblemException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        $name = pathinfo(basename(str_replace('\\', '/', $file->getClientOriginalName())), PATHINFO_FILENAME);
        $entry = Transcription::query()->create([
            'user_id' => $user->id, 'title' => mb_substr($name, 0, 150) ?: 'Aufnahme', 'recording_kind' => $data['recording_kind'], 'concerns_individuals' => $meeting ? $individuals : null,
            'protection_level' => $level, 'status' => 'pending', 'mime_type' => $mime, 'size_bytes' => (int) $file->getSize(),
            'storage_key' => EncryptedFiles::store('recordings', (string) $file->getContent()), 'inference_endpoint_id' => $route->inference_endpoint_id, 'endpoint_label' => $route->endpoint->label(),
            'consent_confirmed_at' => $meeting ? now() : null, 'consent_text_version' => $meeting ? MeetingNotice::VERSION : null,
        ]);
        Transcriber::dispatch($entry);

        return redirect("/transkription/{$entry->id}")->with('status', 'Die Aufnahme ist hochgeladen und wird umgewandelt.');
    }

    public function show(Request $request, string $transcription): Response
    {
        $entry = $this->own($request, $transcription);

        return Inertia::render('transkription/anzeigen', [
            'transcription' => self::summary($entry) + [
                'content' => $entry->content, 'failure_message' => $entry->failure_message, 'model' => $entry->model_label, 'endpoint' => $entry->endpoint_label,
                'has_recording' => $entry->storage_key !== null, 'consent_confirmed_at' => $entry->consent_confirmed_at?->toIso8601ZuluString(),
                'expires_at' => $entry->created_at->copy()->addDays(Transcriber::RETENTION_DAYS)->toIso8601ZuluString(),
            ],
            'conversations' => $entry->conversations()->orderByDesc('last_activity_at')->get()
                ->map(fn (Conversation $c): array => ['id' => $c->id, 'title' => $c->title, 'last_activity_at' => $c->last_activity_at->toIso8601ZuluString()])->all(),
        ]);
    }

    public function download(Request $request, string $transcription): HttpResponse
    {
        $entry = $this->own($request, $transcription);
        abort_if($entry->content === null, 404);
        $name = trim(preg_replace('/[^\pL\pN._ -]+/u', '_', $entry->title) ?? '', ' .') ?: 'transkription';

        return response($entry->content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"transkription.txt\"; filename*=UTF-8''".rawurlencode("{$name}.txt"),
            'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Neue Unterhaltung mit dem Text als Unterlage. Er wird nicht kopiert, damit ein Widerruf ihn überall löscht. */
    public function converse(Request $request, string $transcription): RedirectResponse
    {
        Gate::authorize('conversations.write');
        $entry = $this->own($request, $transcription);
        if ($entry->content === null) {
            return back()->with('error', 'Diese Transkription hat keinen Text.');
        }
        if ($entry->protection_level->needsConfidentialRight()) {
            Gate::authorize('confidential_data.process');
        }
        $conversation = Conversation::query()->create([
            'user_id' => $entry->user_id, 'title' => $entry->title, 'protection_level' => $entry->protection_level, 'transcription_id' => $entry->id,
            'web_search' => false, 'is_pinned' => false, 'last_activity_at' => now(),
        ]);

        return redirect("/chat/{$conversation->id}");
    }

    public function destroy(Request $request, string $transcription): RedirectResponse
    {
        $this->own($request, $transcription)->delete();

        return redirect('/transkription')->with('status', 'Aufnahme, Text und daraus begonnene Unterhaltungen sind gelöscht.');
    }

    /** @return array<string, mixed> */
    private static function summary(Transcription $t): array
    {
        return [
            'id' => $t->id, 'title' => $t->title, 'recording_kind' => $t->recording_kind, 'protection_level' => $t->protection_level->value, 'status' => $t->status,
            'size_bytes' => $t->size_bytes, 'created_at' => $t->created_at->toIso8601ZuluString(),
        ];
    }

    /** Endung und Inhalt müssen zusammenpassen; zurück kommt der einheitliche Typ. */
    private static function type(UploadedFile $file): ?string
    {
        $types = Transcriber::TYPES[mb_strtolower($file->getClientOriginalExtension())] ?? [];
        $found = (new finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());

        return in_array($found, $types, true) ? $types[0] : null;
    }

    private function own(Request $request, string $id): Transcription
    {
        return Transcription::query()->where('user_id', $this->user($request)->id)->findOrFail($id);
    }
}
