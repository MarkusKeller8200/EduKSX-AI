<?php

namespace App\Http\Controllers;

use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Jobs\IndexKnowledgeFile;
use App\Knowledge\TextExtractor;
use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Support\EncryptedFiles;
use App\Support\Links;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Wissenssammlungen (AI-F-08): Dateien hochladen, im Hintergrund indexieren, freigeben. */
class KnowledgeController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('wissen/index', [
            'collections' => KnowledgeCollection::query()->with('owner')->withCount('files')->visibleTo($user)->orderBy('name')->get()->map(fn (KnowledgeCollection $c): array => [
                'id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'protection_level' => $c->protection_level->value, 'sharing_scope' => $c->sharing_scope,
                'owner' => $c->owner->name, 'mine' => $c->owner_id === $user->id, 'files' => (int) $c->getAttribute('files_count'),
            ])->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('knowledge.write');

        return $this->form($request, null);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('knowledge.write');
        $collection = new KnowledgeCollection(['owner_id' => $this->user($request)->id]);
        $this->save($request, $collection);

        return redirect("/wissen/{$collection->id}")->with('status', 'Die Sammlung ist erstellt. Fügen Sie jetzt Dateien hinzu.');
    }

    public function show(Request $request, Gateway $gateway, string $collection): Response
    {
        $user = $this->user($request);
        $collection = KnowledgeCollection::query()->with(['owner', 'files'])->visibleTo($user)->findOrFail($collection);

        $index = $gateway->indexing($collection->protection_level)?->endpoint;

        return Inertia::render('wissen/sammlung', [
            'collection' => [
                'id' => $collection->id, 'name' => $collection->name, 'description' => $collection->description, 'protection_level' => $collection->protection_level->value,
                'sharing_scope' => $collection->sharing_scope, 'owner' => $collection->owner->name, 'editable' => $collection->isEditableBy($user) && $user->can('knowledge.write'),
            ],
            'files' => $collection->files->sortBy('file_name', SORT_NATURAL | SORT_FLAG_CASE)->map(fn (KnowledgeFile $f): array => [
                'id' => $f->id, 'file_name' => $f->file_name, 'size_bytes' => $f->size_bytes, 'index_status' => $f->index_status, 'chunk_count' => $f->chunk_count, 'indexed_at' => $f->indexed_at?->toIso8601ZuluString(),
            ])->values()->all(),
            'indexPlace' => $index !== null ? ['id' => $index->id, 'label' => $index->label(), 'internal' => $index->isInternal()] : null,
            'maxBytes' => config('ai.limits.attachment_bytes'),
        ]);
    }

    public function edit(Request $request, string $collection): Response
    {
        return $this->form($request, $this->editable($request, $collection));
    }

    public function update(Request $request, string $collection): RedirectResponse
    {
        $collection = $this->editable($request, $collection);
        $collection->assertLockVersion($request->input('lock_version'));
        $this->save($request, $collection);

        return redirect("/wissen/{$collection->id}")->with('status', 'Die Sammlung ist gespeichert.');
    }

    public function destroy(Request $request, string $collection): RedirectResponse
    {
        $collection = $this->editable($request, $collection);
        self::delete($collection);

        return redirect('/wissen')->with('status', "Die Sammlung «{$collection->name}» ist mit allen Dateien gelöscht.");
    }

    public static function delete(KnowledgeCollection $collection): void
    {
        $keys = $collection->files()->pluck('storage_key');
        $collection->delete();
        $keys->each(fn (string $key) => EncryptedFiles::delete($key));
    }

    public function upload(Request $request, Gateway $gateway, string $collection): RedirectResponse
    {
        $collection = $this->editable($request, $collection);
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['file', 'max:'.intdiv((int) config('ai.limits.attachment_bytes'), 1024)]]);
        $provider = $this->confirmedProvider($request, $gateway, $collection);
        $files = $request->file('files');
        if ($collection->files()->count() + count($files) > (int) config('ai.limits.knowledge_files_per_collection')) {
            throw ValidationException::withMessages(['files' => 'Eine Sammlung fasst höchstens '.config('ai.limits.knowledge_files_per_collection').' Dateien.']);
        }
        $added = 0;
        $skipped = [];
        foreach ($files as $file) {
            $name = mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 200);
            $mime = TextExtractor::type($file->getPathname(), $name);
            $contents = (string) $file->getContent();
            $hash = EncryptedFiles::hash($contents);
            if ($mime === null || in_array($mime, TextExtractor::IMAGES, true)) {
                $skipped[] = "«{$name}»: Dateityp nicht unterstützt";
            } elseif ($collection->files()->where('content_hash', $hash)->exists()) {
                $skipped[] = "«{$name}»: schon vorhanden";
            } else {
                $entry = KnowledgeFile::query()->create([
                    'knowledge_collection_id' => $collection->id, 'file_name' => $name, 'mime_type' => $mime, 'size_bytes' => strlen($contents),
                    'storage_key' => EncryptedFiles::store('knowledge', $contents), 'content_hash' => $hash, 'index_status' => 'pending',
                ]);
                IndexKnowledgeFile::dispatch($collection->organization_id, $entry->id, $provider);
                $added++;
            }
        }
        $message = back()->with('status', $added > 0 ? ($added === 1 ? 'Eine Datei ist hinzugefügt und wird indexiert.' : "{$added} Dateien sind hinzugefügt und werden indexiert.") : null);

        return $skipped === [] ? $message : $message->with('error', 'Nicht hinzugefügt: '.implode(', ', $skipped).'.');
    }

    public function reindex(Request $request, Gateway $gateway, string $collection): RedirectResponse
    {
        $collection = $this->editable($request, $collection);
        $provider = $this->confirmedProvider($request, $gateway, $collection);
        foreach ($collection->files as $file) {
            $file->forceFill(['index_status' => 'pending'])->save();
            IndexKnowledgeFile::dispatch($collection->organization_id, $file->id, $provider);
        }

        return back()->with('status', 'Die Dateien werden neu indexiert.');
    }

    public function destroyFile(Request $request, string $collection, string $file): RedirectResponse
    {
        $this->editable($request, $collection)->files()->findOrFail($file)->delete();

        return back()->with('status', 'Die Datei ist gelöscht.');
    }

    public function download(Request $request, string $collection, string $file): \Illuminate\Http\Response
    {
        $file = KnowledgeCollection::query()->visibleTo($this->user($request))->findOrFail($collection)->files()->findOrFail($file);
        $response = response(EncryptedFiles::read($file->storage_key), 200, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store, private']);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', str_replace(['/', '%'], '-', $file->file_name), 'datei'));

        return $response;
    }

    private function form(Request $request, ?KnowledgeCollection $collection): Response
    {
        $user = $this->user($request);

        return Inertia::render('wissen/bearbeiten', [
            'collection' => $collection !== null ? [
                'id' => $collection->id, 'name' => $collection->name, 'description' => $collection->description, 'protection_level' => $collection->protection_level->value,
                'sharing_scope' => $collection->sharing_scope, 'group_ids' => $collection->groups()->allRelatedIds()->all(), 'lock_version' => $collection->lock_version,
            ] : null,
            'groups' => AssistantController::groupChoices($user, 'knowledge.share'),
            'mayShare' => $user->can('knowledge.share'),
        ]);
    }

    private function save(Request $request, KnowledgeCollection $collection): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'protection_level' => ['required', Rule::enum(ProtectionLevel::class)],
            'sharing_scope' => ['required', 'in:private,groups,organization'],
            'group_ids' => ['array', 'required_if:sharing_scope,groups'], 'group_ids.*' => ['uuid'],
        ], ['group_ids.required_if' => 'Wählen Sie mindestens eine Gruppe.']);
        $level = ProtectionLevel::from($data['protection_level']);
        if ($level->needsConfidentialRight() && ! $this->user($request)->can('confidential_data.process')) {
            throw ValidationException::withMessages(['protection_level' => 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.']);
        }
        $groups = AssistantController::groupsToShare($request, $collection, $data, 'knowledge.share');
        DB::transaction(function () use ($collection, $data, $level, $groups): void {
            $collection->fill(['name' => $data['name'], 'description' => $data['description'] ?? null, 'protection_level' => $level, 'sharing_scope' => $data['sharing_scope']])->save();
            Links::shareWith($collection, $groups);
        });
    }

    /** Anbieter für den Suchindex, falls es kein eigener Server ist: Die Seite muss genau diesen Ort gezeigt haben. */
    private function confirmedProvider(Request $request, Gateway $gateway, KnowledgeCollection $collection): ?string
    {
        $endpoint = $gateway->indexing($collection->protection_level)?->endpoint;
        if ($endpoint === null || $endpoint->isInternal()) {
            return null;
        }
        if ($request->input('endpoint_id') !== $endpoint->id) {
            throw ValidationException::withMessages(['endpoint_id' => 'Der Ort für den Suchindex hat gewechselt. Prüfen Sie den Hinweis und versuchen Sie es noch einmal.']);
        }

        return $endpoint->id;
    }

    private function editable(Request $request, string $id): KnowledgeCollection
    {
        Gate::authorize('knowledge.write');
        $user = $this->user($request);
        $collection = KnowledgeCollection::query()->visibleTo($user)->findOrFail($id);
        abort_unless($collection->isEditableBy($user), 403);

        return $collection;
    }
}
