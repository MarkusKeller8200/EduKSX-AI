<?php

namespace App\Http\Controllers;

use App\Access\AccountRestrictions;
use App\Support\StepUpCheck;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** «Aufhebungen» für das Schulpräsidium (E84 h, #29). Zeigt nur Geschäftsnummer und Datum, nie das Konto. */
class LiftController extends Controller
{
    public function index(Request $request): Response
    {
        $me = $this->user($request);
        $requests = AccountRestrictions::rows()->whereNotNull('lift_requested_at')->orderBy('lift_requested_at')->get();
        $overdue = AccountRestrictions::overdue(true)->orderBy('review_on')->get(['id', 'case_ref', 'review_on']);
        SecurityLog::step('access.processing.authority_viewed', null, 'ok', $me->organization_id, ['count' => $requests->count() + $overdue->count()], null, new Actor('user', $me->id));

        return Inertia::render('aufhebungen', [
            'requests' => $requests->map(fn (object $r): array => [
                'id' => $r->id, 'case_ref' => $r->case_ref, 'requested_on' => substr((string) $r->lift_requested_at, 0, 10), 'problem' => AccountRestrictions::authorityBlock($r->lift_requested_by_id, $r->lift_requested_at),
            ])->all(),
            'overdue' => $overdue->map(fn (object $r): array => ['id' => $r->id, 'case_ref' => $r->case_ref, 'review_on' => $r->review_on])->all(),
            'waitsUntil' => AccountRestrictions::waitsUntil($me)?->toIso8601ZuluString(),
            'fresh' => StepUp::isFresh($request),
        ]);
    }

    public function confirm(Request $request, string $restriction): RedirectResponse
    {
        StepUpCheck::assertFresh($request);
        AccountRestrictions::confirmLiftAsAuthority($restriction, $this->user($request));

        return back()->with('status', 'Die Einschränkung ist aufgehoben.');
    }
}
