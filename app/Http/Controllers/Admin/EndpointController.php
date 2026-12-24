<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProtectionLevel;
use App\Gateway\EndpointMonitor;
use App\Gateway\GatewayException;
use App\Gateway\SecretStore;
use App\Gateway\UrlGuard;
use App\Http\Controllers\Controller;
use App\Models\InferenceEndpoint;
use App\Support\Demo;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Betriebsorte (AI-F-17): Wer rechnen darf und bis zu welcher Schutzstufe. */
class EndpointController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/betriebsorte/index', [
            'endpoints' => InferenceEndpoint::query()->with('latestCheck')->withCount('deployments')->orderByRaw("endpoint_kind <> 'internal'")->orderBy('name')->get()->map(fn (InferenceEndpoint $e): array => [
                'id' => $e->id, 'name' => $e->name, 'kind' => $e->endpoint_kind, 'location' => $e->location, 'level' => $e->max_protection_level->value, 'approval' => $e->approval_status,
                'dpa' => $e->dpa_status, 'active' => $e->is_active, 'cloud_act' => $e->subject_to_cloud_act, 'models' => (int) $e->getAttribute('deployments_count'),
                'check' => $e->latestCheck !== null ? ['at' => $e->latestCheck->checked_at->toIso8601ZuluString(), 'ok' => $e->latestCheck->is_reachable, 'latency' => $e->latestCheck->latency_ms, 'message' => $e->latestCheck->message] : null,
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/betriebsorte/bearbeiten', ['endpoint' => null, 'secretMissing' => false]);
    }

    public function edit(string $endpoint): Response
    {
        $endpoint = InferenceEndpoint::query()->findOrFail($endpoint);

        return Inertia::render('admin/betriebsorte/bearbeiten', [
            'endpoint' => $endpoint->only(['id', 'name', 'endpoint_kind', 'location', 'base_url', 'api_style', 'secret_reference', 'infrastructure', 'certifications', 'subject_to_cloud_act', 'dpa_status', 'max_protection_level', 'approval_status', 'is_active', 'provider_url', 'remarks', 'lock_version'])
                + ['approved_on' => $endpoint->approved_on?->toDateString()],
            'secretMissing' => $endpoint->secret_reference !== null && ! SecretStore::exists($endpoint->secret_reference),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $endpoint = $this->save($request, new InferenceEndpoint(['api_style' => 'openai']));

        return redirect("/admin/betriebsorte/{$endpoint->id}")->with('status', 'Der Betriebsort ist angelegt.');
    }

    public function update(Request $request, string $endpoint): RedirectResponse
    {
        $endpoint = InferenceEndpoint::query()->findOrFail($endpoint);
        $endpoint->assertLockVersion($request->input('lock_version'));
        $this->save($request, $endpoint);

        return back()->with('status', 'Der Betriebsort ist gespeichert.');
    }

    public function check(EndpointMonitor $monitor, string $endpoint): RedirectResponse
    {
        $check = $monitor->check(InferenceEndpoint::query()->findOrFail($endpoint));

        return $check->is_reachable
            ? back()->with('status', "Die Verbindung steht ({$check->latency_ms} ms).")
            : back()->with('error', 'Die Verbindung steht nicht: '.$check->message);
    }

    public function destroy(string $endpoint): RedirectResponse
    {
        $endpoint = InferenceEndpoint::query()->findOrFail($endpoint);
        $endpoint->delete();
        SecurityLog::record('endpoint.deleted', $endpoint->organization_id, ['endpoint_id' => $endpoint->id]);

        return redirect('/admin/betriebsorte')->with('status', "Der Betriebsort «{$endpoint->name}» ist gelöscht.");
    }

    private function save(Request $request, InferenceEndpoint $endpoint): InferenceEndpoint
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'endpoint_kind' => ['required', 'in:internal,ch_api,ch_gpu,foreign'],
            'location' => ['nullable', 'string', 'max:200'],
            'base_url' => ['required', 'url:http,https', 'max:500'],
            'secret_reference' => ['nullable', 'string', 'regex:'.SecretStore::PATTERN],
            'infrastructure' => ['nullable', 'string', 'max:300'],
            'certifications' => ['nullable', 'string', 'max:300'],
            'subject_to_cloud_act' => ['required', 'boolean'],
            'dpa_status' => ['required', 'in:not_needed,open,in_review,signed'],
            'max_protection_level' => ['required', Rule::enum(ProtectionLevel::class)],
            'approval_status' => ['required', 'in:in_review,approved,rejected'],
            'is_active' => ['required', 'boolean'],
            'provider_url' => ['nullable', 'url:https', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], ['secret_reference.regex' => 'Der Verweis besteht aus Grossbuchstaben, Ziffern und «_», zum Beispiel INFOMANIAK. Den Schlüssel selbst hier nie eintragen.']);
        $this->assertRules($data, $endpoint);

        $approvedNow = $data['approval_status'] === 'approved' && ($endpoint->approval_status ?? null) !== 'approved';
        if ($approvedNow) {
            $data += ['approved_on' => now()->toDateString(), 'approved_by_id' => $this->user($request)->id];
        } elseif ($data['approval_status'] !== 'approved') {
            $data += ['approved_on' => null, 'approved_by_id' => null];
        }
        $endpoint->fill($data)->save();
        SecurityLog::record('endpoint.saved', $endpoint->organization_id, [
            'endpoint_id' => $endpoint->id, 'approval' => $endpoint->approval_status, 'level' => $endpoint->max_protection_level->value, 'active' => $endpoint->is_active,
        ]);

        return $endpoint;
    }

    /** @param array<string, mixed> $data */
    private function assertRules(array $data, InferenceEndpoint $endpoint): void
    {
        $internal = $data['endpoint_kind'] === 'internal';
        $errors = [];
        if ($data['is_active'] && $data['approval_status'] !== 'approved') {
            $errors['is_active'] = 'Aktiv sein kann nur ein freigegebener Betriebsort.';
        }
        if ($data['is_active'] && ! $internal && $data['dpa_status'] !== 'signed') {
            $errors['dpa_status'] = 'Ohne abgeschlossenen Vertrag zur Auftragsdatenbearbeitung bleibt ein Anbieter inaktiv.';
        }
        if ($data['endpoint_kind'] === 'foreign' && $data['approval_status'] === 'approved') {
            $errors['approval_status'] = 'Betriebsorte ausserhalb der Schweiz werden nicht freigegeben.';
        }
        if ($data['max_protection_level'] === ProtectionLevel::Sensitive->value && ! $internal) {
            $errors['max_protection_level'] = '«Besonders schützenswert» läuft nur auf dem internen Server.';
        }
        if ($endpoint->api_style === 'demo') {
            if (! Demo::enabled() && $data['is_active']) {
                $errors['is_active'] = 'Das simulierte Modell gibt es nur in der Vorführung.';
            }
        } else {
            $parts = parse_url((string) $data['base_url']);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $port = (int) ($parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80));
            if (! $internal && UrlGuard::isInternal($host, $port)) {
                $errors['base_url'] = 'Diese Adresse ist als intern eingetragen. Wählen Sie die Art «interner Server».';
            } elseif ($data['is_active']) {
                try {
                    UrlGuard::options((string) $data['base_url']);
                } catch (GatewayException $e) {
                    $errors['base_url'] = $e->getMessage();
                }
            }
        }
        // «intern» ist eine Zusage über den Standort: Nur der Betrieb kann sie über AI_INTERNAL_HOSTS geben
        if ($internal && $data['is_active'] && $endpoint->api_style !== 'demo' && ! isset($errors['base_url'])) {
            $parts = parse_url((string) $data['base_url']);
            if (! UrlGuard::isInternal(strtolower((string) ($parts['host'] ?? '')), (int) ($parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80)))) {
                $errors['base_url'] = 'Diese Adresse steht nicht in AI_INTERNAL_HOSTS. Der Betrieb trägt interne Server dort ein.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
