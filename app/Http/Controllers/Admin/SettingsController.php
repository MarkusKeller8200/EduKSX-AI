<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProtectionLevel;
use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Organisation (AI-F-20) und › Datenschutz (AI-F-21). */
class SettingsController extends Controller
{
    public function organization(): Response
    {
        return Inertia::render('admin/organisation', ['settings' => AiSetting::current()->only(['display_name', 'postal_address', 'phone', 'email', 'website', 'model_instructions', 'lock_version'])]);
    }

    public function updateOrganization(Request $request): RedirectResponse
    {
        return $this->save($request, [
            'display_name' => ['required', 'string', 'max:200'],
            'postal_address' => ['nullable', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:254'],
            'website' => ['nullable', 'url:https,http', 'max:300'],
            'model_instructions' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('admin/datenschutz', ['settings' => AiSetting::current()->only(['retention_days', 'default_protection_level', 'usage_logging', 'personal_data_check', 'show_error_notice', 'lock_version'])]);
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        return $this->save($request, [
            'retention_days' => ['required', 'integer', 'between:1,365'],
            'default_protection_level' => ['required', Rule::enum(ProtectionLevel::class)],
            'usage_logging' => ['required', 'in:metadata,off'],
            'personal_data_check' => ['required', 'boolean'],
            'show_error_notice' => ['required', 'boolean'],
        ]);
    }

    /** @param array<string, list<mixed>> $rules */
    private function save(Request $request, array $rules): RedirectResponse
    {
        $settings = AiSetting::current();
        $settings->assertLockVersion($request->input('lock_version'));
        $settings->fill($request->validate($rules))->save();

        return back()->with('status', 'Die Angaben sind gespeichert.');
    }
}
