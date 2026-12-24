<?php

namespace App\Http\Controllers;

use App\Access\AccountRestrictions;
use App\Access\AccountService;
use App\Access\DataExport;
use App\Auth\SecondFactor;
use App\Chat\UsageLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** «Meine Daten»: eigene Nutzung sehen (#26), eigene Daten herunterladen (#16). Immer nur die angemeldete Person. */
class MyDataController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $this->user($request);
        $status = UsageLimits::status($user);

        return Inertia::render('konto/daten', [
            'usage' => [
                'resumes_at' => $status['resumes_at']?->toIso8601ZuluString(),
                'groups' => array_map(fn (array $g): array => ['name' => $g['name'], 'resumes_at' => $g['resumes_at']->toIso8601ZuluString()], $status['groups']),
            ] + $status,
            'fresh' => SecondFactor::freshIfSetUp($request, $user),
            'restricted' => AccountRestrictions::applies($user),
        ]);
    }

    public function download(Request $request): StreamedResponse|RedirectResponse
    {
        $user = $this->user($request);
        // alles auf einmal: Eine fremd übernommene Sitzung genügt dafür nicht
        if (! SecondFactor::freshIfSetUp($request, $user)) {
            return redirect('/konto/daten')->with('error', 'Melden Sie sich zum Herunterladen neu mit dem zweiten Faktor an (höchstens 10 Minuten her).');
        }
        $file = DataExport::create($user);
        AccountService::log('account.data_exported', $user);

        return response()->stream(function () use ($file): void {
            fpassthru($file);
            fclose($file);
        }, 200, [
            'Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="meine-daten-'.now('Europe/Zurich')->toDateString().'.zip"',
            'Content-Length' => (string) (fstat($file)['size'] ?? 0), 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
