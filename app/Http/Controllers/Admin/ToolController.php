<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProtectionLevel;
use App\Gateway\GatewayException;
use App\Gateway\SecretStore;
use App\Gateway\UrlGuard;
use App\Http\Controllers\Controller;
use App\Models\Tool;
use App\Support\Organization;
use App\Tools\McpClient;
use App\Tools\WebSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Werkzeuge (AI-F-13, AI-F-14). */
class ToolController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/werkzeuge/index', [
            'tools' => Tool::query()->orderBy('name')->get()->map(fn (Tool $t): array => $t->only(['id', 'name', 'tool_kind', 'description', 'server_url', 'max_protection_level', 'is_enabled']))->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/werkzeuge/bearbeiten', ['tool' => null]);
    }

    public function edit(string $tool): Response
    {
        return Inertia::render('admin/werkzeuge/bearbeiten', ['tool' => Tool::query()->findOrFail($tool)->only(['id', 'name', 'tool_kind', 'description', 'server_url', 'secret_reference', 'max_protection_level', 'is_enabled', 'lock_version'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Tool);

        return redirect('/admin/werkzeuge')->with('status', 'Das Werkzeug ist angelegt.');
    }

    public function update(Request $request, string $tool): RedirectResponse
    {
        $tool = Tool::query()->findOrFail($tool);
        $tool->assertLockVersion($request->input('lock_version'));
        $this->save($request, $tool);

        return redirect('/admin/werkzeuge')->with('status', "Das Werkzeug «{$tool->name}» ist gespeichert.");
    }

    public function check(McpClient $mcp, WebSearch $web, string $tool): RedirectResponse
    {
        $tool = Tool::query()->findOrFail($tool);
        try {
            if ($tool->tool_kind === 'web_search') {
                $web->ping($tool);

                return back()->with('status', "«{$tool->name}» ist erreichbar.");
            }
            $names = array_column($mcp->listTools($tool), 'name');
        } catch (GatewayException $e) {
            return back()->with('error', "«{$tool->name}»: ".$e->getMessage());
        }

        return $names === []
            ? back()->with('error', "«{$tool->name}» ist erreichbar, bietet aber keine rein lesenden Werkzeuge an. Andere nutzt EduKSX-AI nicht.")
            : back()->with('status', "«{$tool->name}» ist erreichbar und bietet an: ".implode(', ', $names).'.');
    }

    public function destroy(string $tool): RedirectResponse
    {
        Tool::query()->findOrFail($tool)->delete();

        return redirect('/admin/werkzeuge')->with('status', 'Das Werkzeug ist gelöscht.');
    }

    private function save(Request $request, Tool $tool): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tools', 'name')->where('organization_id', Organization::id())->ignore($tool->id)],
            'tool_kind' => ['required', 'in:web_search,eduksx,mcp'],
            'description' => ['nullable', 'string', 'max:500'],
            'server_url' => ['nullable', 'required_if:is_enabled,true', 'url:http,https', 'max:500'],
            'secret_reference' => ['nullable', 'string', 'regex:'.SecretStore::PATTERN],
            'max_protection_level' => ['required', Rule::enum(ProtectionLevel::class)],
            'is_enabled' => ['required', 'boolean'],
        ], ['server_url.required_if' => 'Zum Einschalten braucht es eine Adresse.', 'secret_reference.regex' => 'Der Verweis besteht aus Grossbuchstaben, Ziffern und «_». Den Schlüssel selbst hier nie eintragen.']);
        $errors = [];
        if ($data['tool_kind'] === 'web_search' && $data['max_protection_level'] !== 'public') {
            $errors['max_protection_level'] = 'Die Websuche gibt es nur bei «öffentlich».';
        }
        if ($data['is_enabled']) {
            try {
                UrlGuard::options((string) $data['server_url']);
            } catch (GatewayException $e) {
                $errors['server_url'] = $e->getMessage();
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $tool->fill($data)->save();
    }
}
