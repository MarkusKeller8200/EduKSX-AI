<?php

namespace App\Http\Controllers;

use App\Gateway\Gateway;
use App\Models\ModelPreference;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** «Meine Modelle»: eigene Favoriten mit Reihenfolge und eigenes Standardmodell (#25). */
class ModelPreferenceController extends Controller
{
    public function edit(Request $request, Gateway $gateway): Response
    {
        Gate::authorize('models.choose');

        return Inertia::render('konto/modelle', ['models' => $gateway->choices($this->user($request))]);
    }

    public function update(Request $request, Gateway $gateway): RedirectResponse
    {
        Gate::authorize('models.choose');
        $user = $this->user($request);
        $data = $request->validate([
            'favorite_ids' => ['present', 'array', 'max:50'], 'favorite_ids.*' => ['uuid', 'distinct'],
            'default_id' => ['nullable', 'uuid'],
        ]);
        /** @var list<string> $favorites */
        $favorites = array_values($data['favorite_ids']);
        $default = $data['default_id'] ?? null;
        foreach (['favorite_ids' => $favorites, 'default_id' => array_filter([$default])] as $field => $ids) {
            foreach ($ids as $id) {
                $model = $gateway->chatModel($id);
                if ($model === null || ! $model->is_enabled || ! $gateway->permits($user, $model)) {
                    throw ValidationException::withMessages([$field => 'Ein gewähltes Modell steht Ihnen nicht mehr zur Verfügung. Laden Sie die Seite neu.']);
                }
            }
        }
        DB::transaction(function () use ($user, $gateway, $favorites, $default): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();   // zwei Fenster speichern nacheinander
            // was gerade ausgeschaltet oder gesperrt ist, steht nicht im Formular und bleibt für später erhalten
            $hidden = ModelPreference::query()->where('user_id', $user->id)->orderBy('favorite_position')->get()->filter(function (ModelPreference $p) use ($user, $gateway): bool {
                $model = $gateway->chatModel($p->model_id);

                return $model === null || ! $model->is_enabled || ! $gateway->permits($user, $model);
            });
            $favorites = array_values([...$favorites, ...$hidden->whereNotNull('favorite_position')->pluck('model_id')->all()]);
            $default ??= $hidden->firstWhere('is_default', true)?->model_id;
            ModelPreference::query()->where('user_id', $user->id)->delete();
            foreach (array_unique(array_filter([...$favorites, $default])) as $id) {
                $position = array_search($id, $favorites, true);
                ModelPreference::query()->create([
                    'user_id' => $user->id, 'model_id' => $id, 'favorite_position' => $position === false ? null : $position + 1,
                    'is_default' => $id === $default, 'created_at' => now(), 'created_by_id' => $user->id,
                ]);
            }
        });

        return back()->with('status', 'Ihre Modelle sind gespeichert.');
    }
}
