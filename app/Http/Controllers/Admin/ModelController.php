<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Http\Controllers\Controller;
use App\Models\DefaultModel;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelCapability;
use App\Models\ModelDeployment;
use App\Models\UserGroup;
use App\Support\Links;
use App\Support\Organization;
use EduKSX\Core\Data\DataChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Modelle (AI-F-15) mit Standardmodell je Schutzstufe (AI-F-16). */
class ModelController extends Controller
{
    public const CAPABILITIES = ['text', 'reasoning', 'code', 'vision', 'multilingual', 'fast', 'tools', 'embedding', 'speech'];

    public function index(): Response
    {
        return Inertia::render('admin/modelle/index', [
            'models' => LanguageModel::query()->with(['capabilities', 'groups', 'deployments.endpoint'])->orderBy('purpose')->orderBy('name')->get()->map(fn (LanguageModel $m): array => [
                'id' => $m->id, 'name' => $m->name, 'identifier' => $m->model_identifier, 'origin' => $m->origin, 'license' => $m->license, 'size' => $m->parameter_size,
                'context' => $m->context_tokens, 'purpose' => $m->purpose, 'enabled' => $m->is_enabled, 'groups' => $m->access_scope === 'groups' ? $m->groups->pluck('name')->sort()->values()->all() : null, 'capabilities' => $m->capabilities->pluck('capability')->all(),
                'endpoints' => $m->deployments->map(fn (ModelDeployment $d): array => ['name' => $d->endpoint->name, 'active' => $d->endpoint->is_active])->all(),
            ])->all(),
            'defaults' => DefaultModel::query()->pluck('model_id', 'protection_level')->all(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(string $model): Response
    {
        return $this->form(LanguageModel::query()->with(['capabilities', 'deployments'])->findOrFail($model));
    }

    public function store(Request $request): RedirectResponse
    {
        $model = $this->save($request, new LanguageModel(['is_enabled' => false]));

        return redirect('/admin/modelle')->with('status', "Das Modell «{$model->name}» ist angelegt und ausgeschaltet. Schalten Sie es nach der Prüfung von Lizenz und Qualität ein.");
    }

    public function update(Request $request, string $model): RedirectResponse
    {
        $model = LanguageModel::query()->findOrFail($model);
        $model->assertLockVersion($request->input('lock_version'));
        $this->save($request, $model);

        return redirect('/admin/modelle')->with('status', "Das Modell «{$model->name}» ist gespeichert.");
    }

    public function toggle(Request $request, string $model): RedirectResponse
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $model = LanguageModel::query()->with('deployments')->findOrFail($model);
        if ($enabled && $model->deployments->isEmpty()) {
            return back()->with('error', "«{$model->name}» läuft auf keinem Betriebsort. Wählen Sie zuerst einen aus.");
        }
        $model->forceFill(['is_enabled' => $enabled])->save();

        return back()->with('status', "«{$model->name}» ist ".($enabled ? 'eingeschaltet.' : 'ausgeschaltet.'));
    }

    public function destroy(string $model): RedirectResponse
    {
        $model = LanguageModel::query()->findOrFail($model);
        $model->delete();

        return redirect('/admin/modelle')->with('status', "Das Modell «{$model->name}» ist gelöscht.");
    }

    public function defaults(Request $request, Gateway $gateway): RedirectResponse
    {
        $data = $request->validate(array_fill_keys(array_map(fn (string $l): string => 'defaults.'.$l, ProtectionLevel::values()), ['nullable', 'uuid']));
        DB::transaction(function () use ($data, $gateway): void {
            foreach (ProtectionLevel::cases() as $level) {
                $id = $data['defaults'][$level->value] ?? null;
                DefaultModel::query()->where('protection_level', $level->value)->delete();
                if ($id === null) {
                    continue;
                }
                $model = $gateway->chatModel($id);
                if ($model === null || $gateway->route($model, $level) === null) {
                    throw ValidationException::withMessages(["defaults.{$level->value}" => "Dieses Modell hat keinen freigegebenen Betriebsort für «{$level->label()}»."]);
                }
                DefaultModel::query()->create(['protection_level' => $level, 'model_id' => $id]);
            }
        });

        return back()->with('status', 'Die Standardmodelle sind gespeichert.');
    }

    private function form(?LanguageModel $model): Response
    {
        return Inertia::render('admin/modelle/bearbeiten', [
            'model' => $model !== null ? $model->only(['id', 'name', 'model_identifier', 'origin', 'license', 'parameter_size', 'context_tokens', 'model_card_url', 'purpose', 'description', 'access_scope', 'lock_version']) + [
                'group_ids' => $model->groups->modelKeys(),
                'capabilities' => $model->capabilities->pluck('capability')->all(),
                'deployments' => $model->deployments->map(fn (ModelDeployment $d): array => ['endpoint_id' => $d->inference_endpoint_id, 'remote_model_name' => $d->remote_model_name, 'priority' => $d->priority])->all(),
            ] : null,
            'groups' => UserGroup::query()->orderBy('name')->get()->map(fn (UserGroup $g): array => ['id' => $g->id, 'name' => $g->name])->all(),
            'endpoints' => InferenceEndpoint::query()->orderBy('name')->get()->map(fn (InferenceEndpoint $e): array => ['id' => $e->id, 'name' => $e->name, 'internal' => $e->isInternal(), 'active' => $e->is_active])->all(),
        ]);
    }

    private function save(Request $request, LanguageModel $model): LanguageModel
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'model_identifier' => ['required', 'string', 'max:200', Rule::unique('models', 'model_identifier')->where('organization_id', Organization::id())->ignore($model->id)],
            'origin' => ['nullable', 'string', 'max:200'], 'license' => ['nullable', 'string', 'max:200'], 'parameter_size' => ['nullable', 'string', 'max:60'],
            'context_tokens' => ['nullable', 'integer', 'between:1024,10000000'], 'model_card_url' => ['nullable', 'url:https', 'max:500'],
            'purpose' => ['required', 'in:chat,embedding,transcription'], 'description' => ['nullable', 'string', 'max:500'],
            'access_scope' => ['required', 'in:organization,groups'],
            'group_ids' => ['array', Rule::requiredIf($request->input('access_scope') === 'groups' && $request->input('purpose') === 'chat')],
            'group_ids.*' => ['uuid', 'distinct', Rule::exists('user_groups', 'id')->where('organization_id', Organization::id())],
            'capabilities' => ['array'], 'capabilities.*' => ['distinct', Rule::in(self::CAPABILITIES)],
            'deployments' => ['array'], 'deployments.*.endpoint_id' => ['required', 'uuid', 'distinct', Rule::exists('inference_endpoints', 'id')->where('organization_id', Organization::id())],
            'deployments.*.remote_model_name' => ['nullable', 'string', 'max:200'], 'deployments.*.priority' => ['required', 'integer', 'between:1,999'],
        ], ['group_ids.required' => 'Wählen Sie mindestens eine Gruppe.']);
        if ($data['purpose'] !== 'chat') {   // Suchindex und Transkription wählt niemand selbst
            $data['access_scope'] = 'organization';
        }
        DB::transaction(function () use ($model, $data): void {
            $model->fill(collect($data)->except(['capabilities', 'deployments', 'group_ids'])->all())->save();
            $this->saveGroups($model, $data['access_scope'] === 'groups' ? array_values($data['group_ids'] ?? []) : []);
            $model->capabilities()->delete();
            foreach ($data['capabilities'] ?? [] as $capability) {
                ModelCapability::query()->create(['model_id' => $model->id, 'capability' => $capability]);
            }
            $model->deployments()->delete();
            foreach ($data['deployments'] ?? [] as $row) {
                ModelDeployment::query()->create(['model_id' => $model->id, 'inference_endpoint_id' => $row['endpoint_id'], 'remote_model_name' => $row['remote_model_name'] ?? null, 'priority' => $row['priority'], 'created_by_id' => auth()->id()]);
            }
        });

        return $model;
    }

    /**
     * Gruppen setzen. Die Verknüpfung liegt neben dem Modell, darum hier von Hand: Eintrag in der Historie und neuer
     * Bearbeitungsstand, damit ein älteres offenes Formular entzogene Gruppen nicht wieder freigibt.
     *
     * @param  list<string>  $ids
     */
    private function saveGroups(LanguageModel $model, array $ids): void
    {
        $before = $model->groups()->pluck('user_groups.id')->sort()->values()->all();
        $after = collect($ids)->sort()->values()->all();
        if ($before === $after) {
            return;
        }
        Links::sync($model->groups(), $ids);
        if (! $model->wasChanged('lock_version') && ! $model->wasRecentlyCreated) {
            LanguageModel::query()->whereKey($model->id)->increment('lock_version');
        }
        DataChanges::write('models', $model->id, 'updated', ['group_ids' => ['old' => $before, 'new' => $after]], $model->organization_id);
    }
}
