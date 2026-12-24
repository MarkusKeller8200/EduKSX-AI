<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProtectionLevel;
use App\Gateway\EndpointMonitor;
use App\Http\Controllers\Controller;
use App\Models\InferenceEndpoint;
use App\Models\KnowledgeFile;
use App\Models\Message;
use App\Models\UsageEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Systemzustand (AI-F-22): nur Zahlen, keine Personen und keine Inhalte. */
class StatusController extends Controller
{
    public function index(): Response
    {
        $since = now()->subDays(30);
        $usage = UsageEvent::query()->where('occurred_at', '>=', $since)
            ->leftJoin('models', 'models.id', '=', 'usage_events.model_id')->groupBy('models.name')
            ->selectRaw("coalesce(models.name, 'ohne Modell') as name, count(*) as requests, sum(input_tokens + output_tokens) as tokens, avg(duration_ms) as duration, sum(case when outcome = 'error' then 1 else 0 end) as errors, sum(case when outcome = 'blocked' then 1 else 0 end) as blocked")
            ->orderByDesc('requests')->toBase()->get()->map(fn (object $r): array => array_map(fn (mixed $v): mixed => is_numeric($v) ? (int) round((float) $v) : $v, (array) $r))->all();
        $feedback = Message::query()->whereNotNull('feedback')->where('created_at', '>=', $since)->groupBy('feedback', 'feedback_reason')
            ->selectRaw('feedback, feedback_reason, count(*) as total')->toBase()->get()->all();
        $levels = UsageEvent::query()->where('occurred_at', '>=', $since)->groupBy('protection_level')->selectRaw('protection_level, count(*) as total')->toBase()->pluck('total', 'protection_level');

        return Inertia::render('admin/systemzustand', [
            'endpoints' => InferenceEndpoint::query()->with('latestCheck')->where('is_active', true)->orderBy('name')->get()->map(fn (InferenceEndpoint $e): array => [
                'id' => $e->id, 'name' => $e->label(), 'ok' => $e->latestCheck?->is_reachable, 'latency' => $e->latestCheck?->latency_ms, 'gpu' => $e->latestCheck?->gpu_load_percent,
                'message' => $e->latestCheck?->message, 'at' => $e->latestCheck?->checked_at->toIso8601ZuluString(),
            ])->all(),
            'index' => KnowledgeFile::query()->groupBy('index_status')->selectRaw('index_status, count(*) as total')->toBase()->pluck('total', 'index_status'),
            'queue' => ['waiting' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()],
            'usage' => $usage,
            'levels' => array_map(fn (ProtectionLevel $l): array => ['level' => $l->value, 'total' => (int) ($levels[$l->value] ?? 0)], ProtectionLevel::cases()),
            'feedback' => $feedback,
        ]);
    }

    public function check(EndpointMonitor $monitor): RedirectResponse
    {
        $endpoints = InferenceEndpoint::query()->where('is_active', true)->get();
        $failed = $endpoints->filter(fn (InferenceEndpoint $e): bool => ! $monitor->check($e)->is_reachable)->count();

        return $failed === 0
            ? back()->with('status', 'Alle aktiven Betriebsorte sind erreichbar.')
            : back()->with('error', "{$failed} von {$endpoints->count()} Betriebsorten sind nicht erreichbar.");
    }
}
