<?php

namespace App\Gateway;

use App\Enums\ModelPurpose;
use App\Enums\ProtectionLevel;
use App\Models\DefaultModel;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelDeployment;
use App\Models\ModelPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Weiterleitung nach Schutzstufe (AI-NF-02): erster aktiver, freigegebener Betriebsort des Modells, der die Stufe
 * bearbeiten darf, der interne Server zuerst. Gibt es keinen, geht nichts hinaus. Nur diese Klasse wählt Betriebsorte
 * und Modelle. Die Freigabe pro Gruppe (#23) gilt zusätzlich zur Schutzstufe und lockert sie nie.
 */
class Gateway
{
    public const NOT_PERMITTED = 'Nur für bestimmte Gruppen freigegeben.';

    /** @var Collection<int, LanguageModel>|null */
    private ?Collection $models = null;

    /** @var array<string, list<string>> Gruppen je Person */
    private array $groups = [];

    /** @var array<string, Collection<int, ModelPreference>> Favoriten und Standardmodell je Person */
    private array $preferences = [];

    /** @var array<string, string>|null Standardmodell der Verwaltung je Stufe */
    private ?array $defaults = null;

    public function route(LanguageModel $model, ProtectionLevel $level): ?ModelDeployment
    {
        if (! $model->is_enabled) {
            return null;
        }

        return $model->deployments
            ->filter(fn (ModelDeployment $d): bool => $d->endpoint->accepts($level))
            ->sortBy(fn (ModelDeployment $d): array => [$d->endpoint->isInternal() ? 0 : 1, $d->priority, $d->id])
            ->first();
    }

    /** Darf diese Person das Modell verwenden? Bei mehreren Gruppen genügt eine. */
    public function permits(User $user, LanguageModel $model): bool
    {
        if ($model->access_scope !== 'groups') {
            return true;
        }
        $mine = $this->groups[$user->id] ??= array_values($user->groups()->pluck('user_groups.id')->all());

        return $model->groups->contains(fn ($group): bool => in_array($group->id, $mine, true));
    }

    /** Ort, an dem der Suchindex einer Sammlung dieser Stufe entsteht (#35): bevorzugt auf einem internen Betriebsort. */
    public function indexing(ProtectionLevel $level): ?ModelDeployment
    {
        $routes = $this->catalog()->where('purpose', 'embedding')->toBase()->map(fn (LanguageModel $m): ?ModelDeployment => $this->route($m, $level))->filter();

        return $routes->first(fn (ModelDeployment $d): bool => $d->endpoint->isInternal()) ?? $routes->first();
    }

    /**
     * Einbettung auf einem internen Betriebsort, sonst nur beim genannten Anbieter: jenem, den die Person beim Hochladen
     * gesehen hat oder der auch die Antwort schreibt. So geht nichts an einen Ort, den die Oberfläche nicht nennt.
     */
    public function embedding(ProtectionLevel $level, ?string $providerId, ?string $modelId = null): ?ModelDeployment
    {
        return $this->catalog()->where('purpose', 'embedding')->where('is_enabled', true)
            ->filter(fn (LanguageModel $m): bool => $modelId === null || $m->id === $modelId)
            ->toBase()->flatMap(fn (LanguageModel $m): array => $m->deployments->sortBy(['priority', 'id'])->values()->all())
            ->filter(fn (ModelDeployment $d): bool => $d->endpoint->accepts($level) && ($d->endpoint->isInternal() || $d->inference_endpoint_id === $providerId))
            ->sortBy(fn (ModelDeployment $d): int => $d->endpoint->isInternal() ? 0 : 1)
            ->first();
    }

    /** Umwandlung von Aufnahmen (AI-F-23): bevorzugt auf einem internen Betriebsort. */
    public function transcription(User $user, ProtectionLevel $level): ?ModelDeployment
    {
        if ($level->needsConfidentialRight() && ! $user->can('confidential_data.process')) {
            return null;
        }
        $routes = $this->catalog()->where('purpose', 'transcription')->filter(fn (LanguageModel $m): bool => $this->permits($user, $m))
            ->toBase()->map(fn (LanguageModel $m): ?ModelDeployment => $this->route($m, $level))->filter();

        return $routes->first(fn (ModelDeployment $d): bool => $d->endpoint->isInternal()) ?? $routes->first();
    }

    public function chatModel(string $id): ?LanguageModel
    {
        return $this->catalog()->where('purpose', 'chat')->firstWhere('id', $id);
    }

    /**
     * «Auto» oder Wahl nach Zweck (#24), nach festen Regeln und ohne Blick auf den Inhalt: nur Modelle, die für Person und
     * Stufe zulässig sind und die Fähigkeit haben; bei Bildern bevorzugt solche mit Bildverständnis. Darunter zuerst das
     * eigene Standardmodell, dann jenes der Verwaltung, dann das erste nach Namen.
     */
    public function pick(User $user, ProtectionLevel $level, ?ModelPurpose $purpose = null, bool $images = false): ?LanguageModel
    {
        $models = $this->catalog()->where('purpose', 'chat')->filter(fn (LanguageModel $m): bool => $this->permits($user, $m)
            && $this->route($m, $level) !== null && ($purpose === null || $m->can($purpose->value)));
        if ($images) {
            $seeing = $models->filter(fn (LanguageModel $m): bool => $m->can('vision'));
            $models = $seeing->isNotEmpty() ? $seeing : $models;
        }
        $own = $user->can('models.choose') ? $this->preferences($user)->firstWhere('is_default', true)?->model_id : null;
        $this->defaults ??= DefaultModel::query()->get()->mapWithKeys(fn (DefaultModel $d): array => [$d->protection_level->value => $d->model_id])->all();

        return $models->firstWhere('id', $own) ?? $models->firstWhere('id', $this->defaults[$level->value] ?? null) ?? $models->first();
    }

    /**
     * Ergebnis von `pick` für die Anzeige im Chat: je Wahl und Stufe das Modell ohne und mit Bildern.
     *
     * @return array<string, array<string, array{text: string|null, images: string|null}>>
     */
    public function picks(User $user): array
    {
        $picks = [];
        foreach ([null, ...ModelPurpose::cases()] as $purpose) {
            foreach (ProtectionLevel::cases() as $level) {
                $picks[$purpose->value ?? 'auto'][$level->value] = [
                    'text' => $this->pick($user, $level, $purpose)?->id,
                    'images' => $this->pick($user, $level, $purpose, true)?->id,
                ];
            }
        }

        return $picks;
    }

    /**
     * Modelle für die Auswahl, je Stufe mit Betriebsort oder Grund der Sperre (AI-F-03, AI-F-05); eigene Favoriten zuerst.
     *
     * @return list<array<string, mixed>>
     */
    public function choices(User $user): array
    {
        $confidential = $user->can('confidential_data.process');
        $preferences = $this->preferences($user)->keyBy('model_id');
        $position = fn (LanguageModel $m): int => $preferences->get($m->id)->favorite_position ?? PHP_INT_MAX;

        return array_values($this->catalog()->where('purpose', 'chat')->where('is_enabled', true)->sortBy($position)->map(function (LanguageModel $model) use ($user, $confidential, $preferences): array {
            $permitted = $this->permits($user, $model);
            $levels = [];
            foreach (ProtectionLevel::cases() as $level) {
                $route = $this->route($model, $level);
                $levels[$level->value] = match (true) {
                    ! $permitted => ['allowed' => false, 'reason' => self::NOT_PERMITTED],
                    $level->needsConfidentialRight() && ! $confidential => ['allowed' => false, 'reason' => 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.'],
                    $route === null => ['allowed' => false, 'reason' => 'Kein freigegebener Betriebsort für «'.$level->label().'».'],
                    default => ['allowed' => true, 'endpoint' => $route->endpoint->label(), 'place' => InferenceEndpoint::place($route->endpoint->endpoint_kind)],
                };
            }
            $preference = $preferences->get($model->id);

            return [
                'id' => $model->id, 'name' => $model->name, 'description' => $model->description, 'origin' => $model->origin,
                'capabilities' => $model->capabilities->pluck('capability')->values()->all(), 'levels' => $levels, 'is_permitted' => $permitted,
                'is_favorite' => $preference?->favorite_position !== null, 'is_default' => $preference !== null && $preference->is_default,
            ];
        })->all());
    }

    /** @return Collection<int, ModelPreference> */
    private function preferences(User $user): Collection
    {
        return $this->preferences[$user->id] ??= ModelPreference::query()->where('user_id', $user->id)->orderBy('favorite_position')->get();
    }

    /** @return Collection<int, LanguageModel> */
    private function catalog(): Collection
    {
        return $this->models ??= LanguageModel::query()->with(['capabilities', 'groups', 'deployments.endpoint', 'deployments.model'])->orderBy('name')->get();
    }
}
