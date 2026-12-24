<?php

namespace App\Http\Controllers\Admin;

use App\Chat\UsageLimits;
use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\UserGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Nutzungslimit (#26): Limits setzen. Den Verbrauch sieht die Verwaltung nicht, auch nicht je Gruppe. */
class UsageLimitController extends Controller
{
    public function edit(): Response
    {
        $settings = AiSetting::current();

        return Inertia::render('admin/nutzungslimit', [
            'settings' => $settings->only(['usage_limit_tokens', 'usage_window_hours', 'lock_version']),
            'windows' => UsageLimits::WINDOWS,
            'minimum' => UsageLimits::MIN_GROUP,
            'groups' => UserGroup::query()->withCount('members')->orderBy('name')->get()->map(fn (UserGroup $g): array => [
                'id' => $g->id, 'name' => $g->name, 'limit' => $g->usage_limit_tokens, 'members' => (int) $g->getAttribute('members_count'),
            ])->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = AiSetting::current();
        $settings->assertLockVersion($request->input('lock_version'));
        $tokens = ['nullable', 'integer', 'between:1000,1000000000'];
        $data = $request->validate([
            'usage_limit_tokens' => $tokens, 'usage_window_hours' => ['required', Rule::in(UsageLimits::WINDOWS)],
            'groups' => ['array'], 'groups.*.id' => ['required', 'uuid'], 'groups.*.limit' => $tokens,
        ], [], ['usage_limit_tokens' => 'Limit pro Person', 'groups.*.limit' => 'Limit der Gruppe']);
        $limits = array_column($data['groups'] ?? [], 'limit', 'id');
        DB::transaction(function () use ($settings, $data, $limits): void {
            $settings->fill(['usage_limit_tokens' => $data['usage_limit_tokens'] ?? null, 'usage_window_hours' => (int) $data['usage_window_hours']])->save();
            foreach (UserGroup::query()->whereKey(array_keys($limits))->get() as $group) {
                $group->fill(['usage_limit_tokens' => $limits[$group->id]])->save();
            }
        });
        UsageLimits::prune();

        return back()->with('status', 'Das Nutzungslimit ist gespeichert.');
    }
}
