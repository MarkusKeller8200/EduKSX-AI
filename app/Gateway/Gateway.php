<?php

namespace App\Gateway;

use App\Enums\ProtectionLevel;
use App\Models\DefaultModel;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelDeployment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Weiterleitung nach Schutzstufe (AI-NF-02): erster aktiver, freigegebener Betriebsort des Modells, der die Stufe
 * bearbeiten darf, der interne Server zuerst. Gibt es keinen, geht nichts hinaus. Nur diese Klasse wählt Betriebsorte.
 */
class Gateway
{
    /** @var Collection<int, LanguageModel>|null */
    private ?Collection $models = null;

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

    /** Einbettung für den Suchindex: immer auf einem internen Betriebsort (KONZEPT-AI §6), unabhängig von der Stufe. */
    public function embedding(ProtectionLevel $level): ?ModelDeployment
    {
        foreach ($this->catalog()->where('purpose', 'embedding') as $model) {
            $route = $this->route($model, $level);
            if ($route !== null && $route->endpoint->isInternal()) {
                return $route;
            }
        }

        return null;
    }

    /** Modell für eine Unterhaltung: das gewählte, sonst das Standardmodell der Stufe, sonst das erste zulässige. */
    public function modelFor(?string $modelId, ProtectionLevel $level): ?LanguageModel
    {
        $chat = $this->catalog()->where('purpose', 'chat');
        if ($modelId !== null) {
            return $chat->firstWhere('id', $modelId);
        }
        $default = DefaultModel::query()->where('protection_level', $level->value)->value('model_id');
        $model = $default !== null ? $chat->firstWhere('id', $default) : null;

        return $model !== null && $this->route($model, $level) !== null
            ? $model
            : $chat->first(fn (LanguageModel $m): bool => $this->route($m, $level) !== null);
    }

    /**
     * Modelle für die Auswahl, je Stufe mit Betriebsort oder Grund der Sperre (AI-F-03, AI-F-05).
     *
     * @return list<array<string, mixed>>
     */
    public function choices(User $user): array
    {
        $confidential = $user->can('confidential_data.process');

        return array_values($this->catalog()->where('purpose', 'chat')->where('is_enabled', true)->map(function (LanguageModel $model) use ($confidential): array {
            $levels = [];
            foreach (ProtectionLevel::cases() as $level) {
                $route = $this->route($model, $level);
                $levels[$level->value] = match (true) {
                    $level->needsConfidentialRight() && ! $confidential => ['allowed' => false, 'reason' => 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.'],
                    $route === null => ['allowed' => false, 'reason' => 'Kein freigegebener Betriebsort für «'.$level->label().'».'],
                    default => ['allowed' => true, 'endpoint' => $route->endpoint->label(), 'place' => InferenceEndpoint::place($route->endpoint->endpoint_kind)],
                };
            }

            return [
                'id' => $model->id, 'name' => $model->name, 'description' => $model->description, 'origin' => $model->origin,
                'capabilities' => $model->capabilities->pluck('capability')->values()->all(), 'levels' => $levels,
            ];
        })->all());
    }

    /** @return Collection<int, LanguageModel> */
    private function catalog(): Collection
    {
        return $this->models ??= LanguageModel::query()->with(['capabilities', 'deployments.endpoint', 'deployments.model'])->orderBy('name')->get();
    }
}
