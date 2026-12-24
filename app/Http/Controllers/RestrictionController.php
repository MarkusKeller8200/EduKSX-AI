<?php

namespace App\Http\Controllers;

use App\Access\AccountRestrictions;
use App\Models\User;
use EduKSX\Core\Access\ProcessingRestrictions;
use EduKSX\Core\Auth\StepUp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** «Eingeschränkte Konten» für die Rolle «Datenschutz» (#16). Zeigt nie Inhalte oder die Nutzung eines Kontos. */
class RestrictionController extends Controller
{
    public function index(Request $request): Response
    {
        $me = $this->user($request);
        $rows = AccountRestrictions::rows()->orderBy('review_on')->get();
        $names = User::query()->whereKey($rows->pluck('record_id')->all())->pluck('name', 'id');

        return Inertia::render('einschraenkungen', [
            'restrictions' => $rows->map(fn (object $r): array => [
                'id' => $r->id, 'name' => $names[$r->record_id] ?? 'Unbekanntes Konto', 'case_ref' => $r->case_ref, 'review_on' => $r->review_on,
                'due' => $r->review_on <= now('Europe/Zurich')->toDateString(), 'lift_requested' => $r->lift_requested_at !== null,
                'may_confirm' => $r->lift_requested_by_id !== null && $r->lift_requested_by_id !== $me->id && $r->record_id !== $me->id,
            ])->all(),
            'users' => User::query()->whereKeyNot($me->id)->whereKeyNot($rows->pluck('record_id')->all())->orderBy('name')->get(['id', 'name', 'email'])->map(fn (User $u): array => ['id' => $u->id, 'name' => "{$u->name} ({$u->email})"])->all(),
            // Wer die Rolle hat, sehen alle mit dieser Rolle: So fällt ein neues Konto auf
            'holders' => User::query()->whereHas('role.permissions', fn ($q) => $q->where('permission', AccountRestrictions::ABILITY))->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'since' => $u->created_at?->toIso8601ZuluString(), 'waits_until' => AccountRestrictions::waitsUntil($u)?->toIso8601ZuluString(),
            ])->all(),
            'fresh' => StepUp::isFresh($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertFresh($request);
        $data = $request->validate([
            'user_id' => ['required', 'uuid'],
            'case_ref' => ['required', 'string', 'regex:'.ProcessingRestrictions::CASE_PATTERN],
        ] + self::reviewRule(), ['case_ref.regex' => 'Buchstaben, Ziffern, Punkt, Strich und Schrägstrich, mindestens eine Ziffer, keine Namen.'], ['case_ref' => 'Geschäftsnummer', 'user_id' => 'Konto', 'review_on' => 'Überprüfung']);
        $account = User::query()->whereKey($data['user_id'])->first() ?? throw ValidationException::withMessages(['user_id' => 'Dieses Konto gibt es nicht mehr.']);
        AccountRestrictions::restrict($account, $this->user($request), $data['case_ref'], $data['review_on']);

        return back()->with('status', "Die Bearbeitung des Kontos «{$account->name}» ist ab sofort eingeschränkt.");
    }

    public function review(Request $request, string $restriction): RedirectResponse
    {
        $this->assertFresh($request);
        $data = $request->validate(self::reviewRule(), [], ['review_on' => 'Überprüfung']);
        AccountRestrictions::review($restriction, $this->user($request), $data['review_on']);

        return back()->with('status', 'Das Datum der nächsten Überprüfung ist gespeichert.');
    }

    public function lift(Request $request, string $restriction): RedirectResponse
    {
        $this->assertFresh($request);
        $step = $request->validate(['step' => ['required', Rule::in(['request', 'confirm', 'reject'])]])['step'];
        $me = $this->user($request);
        [$run, $message] = match ($step) {
            'request' => [AccountRestrictions::requestLift(...), 'Die Aufhebung ist beantragt. Eine zweite Person mit der Rolle «Datenschutz» bestätigt sie innert 30 Tagen.'],
            'confirm' => [AccountRestrictions::confirmLift(...), 'Die Einschränkung ist aufgehoben.'],
            default => [AccountRestrictions::rejectLift(...), 'Der Antrag ist abgelehnt. Die Einschränkung bleibt bestehen.'],
        };
        $run($restriction, $me);

        return back()->with('status', $message);
    }

    /** @return array<string, list<string>> */
    private static function reviewRule(): array
    {
        return ['review_on' => ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:'.now()->addYear()->toDateString()]];
    }

    /** Jeder Schritt braucht einen frischen zweiten Faktor (E84 b). */
    private function assertFresh(Request $request): void
    {
        if (! StepUp::isFresh($request)) {
            throw ValidationException::withMessages(['session' => 'Melden Sie sich dafür neu mit dem zweiten Faktor an (höchstens 10 Minuten her).']);
        }
    }
}
