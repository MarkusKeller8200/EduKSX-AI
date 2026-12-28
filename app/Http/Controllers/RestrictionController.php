<?php

namespace App\Http\Controllers;

use App\Access\AccountRestrictions;
use App\Models\Transcription;
use App\Models\User;
use App\Support\StepUpCheck;
use Carbon\CarbonImmutable;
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
    private const CASE_HINT = 'Buchstaben, Ziffern, Punkt, Strich und Schrägstrich, mindestens eine Ziffer, keine Namen.';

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
            // Wer die Rollen hat, sehen alle mit der Rolle «Datenschutz»: So fällt ein neues Konto auf
            'holders' => self::people(AccountRestrictions::ABILITY),
            'authorities' => self::people(AccountRestrictions::CONFIRM_ABILITY),
            'fresh' => StepUp::isFresh($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        StepUpCheck::assertFresh($request);
        $data = $request->validate([
            'user_id' => ['required', 'uuid'],
            'case_ref' => ['required', 'string', 'regex:'.ProcessingRestrictions::CASE_PATTERN],
        ] + self::reviewRule(), ['case_ref.regex' => self::CASE_HINT], ['case_ref' => 'Geschäftsnummer', 'user_id' => 'Konto', 'review_on' => 'Überprüfung']);
        $account = User::query()->whereKey($data['user_id'])->first() ?? throw ValidationException::withMessages(['user_id' => 'Dieses Konto gibt es nicht mehr.']);
        AccountRestrictions::restrict($account, $this->user($request), $data['case_ref'], $data['review_on']);

        return back()->with('status', "Die Bearbeitung des Kontos «{$account->name}» ist ab sofort eingeschränkt.");
    }

    public function review(Request $request, string $restriction): RedirectResponse
    {
        StepUpCheck::assertFresh($request);
        $data = $request->validate(self::reviewRule(), [], ['review_on' => 'Überprüfung']);
        AccountRestrictions::review($restriction, $this->user($request), $data['review_on']);

        return back()->with('status', 'Das Datum der nächsten Überprüfung ist gespeichert.');
    }

    public function lift(Request $request, string $restriction): RedirectResponse
    {
        StepUpCheck::assertFresh($request);
        $step = $request->validate(['step' => ['required', Rule::in(['request', 'confirm', 'reject'])]])['step'];
        $me = $this->user($request);
        [$run, $message] = match ($step) {
            'request' => [AccountRestrictions::requestLift(...), 'Die Aufhebung ist beantragt. Eine zweite Person mit der Rolle «Datenschutz» bestätigt sie innert 30 Tagen. Gibt es keine, bestätigt das Schulpräsidium.'],
            'confirm' => [AccountRestrictions::confirmLift(...), 'Die Einschränkung ist aufgehoben.'],
            default => [AccountRestrictions::rejectLift(...), 'Der Antrag ist abgelehnt. Die Einschränkung bleibt bestehen.'],
        };
        $run($restriction, $me);

        return back()->with('status', $message);
    }

    /** Widerruf einer Einwilligung (#33): Sitzungen zum Datum suchen, ohne Titel und Text. */
    public function meetings(Request $request, string $restriction): Response
    {
        $row = AccountRestrictions::rows()->where('id', $restriction)->first();
        abort_if($row === null, 404);
        $actor = $this->user($request);
        try {
            $data = $request->validate([
                'datum' => ['nullable', 'required_with:geschaeft', 'date_format:Y-m-d', 'before_or_equal:today'],
                'geschaeft' => ['nullable', 'required_with:datum', 'string', 'regex:'.ProcessingRestrictions::CASE_PATTERN],
            ], ['geschaeft.regex' => self::CASE_HINT], ['datum' => 'Datum der Sitzung', 'geschaeft' => 'Geschäftsnummer']);
            $found = isset($data['datum']) ? AccountRestrictions::meetings($restriction, $actor, CarbonImmutable::parse($data['datum'], 'Europe/Zurich'), $data['geschaeft']) : null;
        } catch (ValidationException $e) {
            throw $e->redirectTo("/einschraenkungen/{$restriction}/widerruf");   // ohne Suche, sonst dreht sich die Weiterleitung im Kreis
        }

        return Inertia::render('widerruf', [
            'restriction' => ['id' => $row->id, 'name' => User::query()->whereKey($row->record_id)->value('name') ?? 'Unbekanntes Konto'],
            'date' => $data['datum'] ?? null, 'caseRef' => $data['geschaeft'] ?? null, 'days' => AccountRestrictions::MEETING_DAYS, 'fresh' => StepUp::isFresh($request),
            'meetings' => $found?->map(fn (Transcription $t): array => [
                'id' => $t->id, 'uploaded_at' => $t->created_at->toIso8601ZuluString(), 'has_recording' => $t->storage_key !== null, 'has_text' => $t->status === 'done',
                'conversations' => (int) $t->getAttribute('conversations_count'),
            ])->all(),
        ]);
    }

    public function withdraw(Request $request, string $restriction, string $transcription): RedirectResponse
    {
        StepUpCheck::assertFresh($request);
        $data = $request->validate(['case_ref' => ['required', 'string', 'regex:'.ProcessingRestrictions::CASE_PATTERN]], ['case_ref.regex' => self::CASE_HINT], ['case_ref' => 'Geschäftsnummer']);
        AccountRestrictions::withdrawConsent($restriction, $this->user($request), $transcription, $data['case_ref']);

        return redirect('/einschraenkungen')->with('status', 'Aufnahme, Text und daraus begonnene Unterhaltungen sind gelöscht. Das Konto bleibt eingeschränkt.');
    }

    /** @return list<array<string, string|null>> */
    private static function people(string $ability): array
    {
        return array_values(AccountRestrictions::holders($ability)->with('role.permissions')->orderBy('name')->get()->map(fn (User $u): array => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'since' => $u->created_at?->toIso8601ZuluString(), 'waits_until' => AccountRestrictions::waitsUntil($u)?->toIso8601ZuluString(),
        ])->all());
    }

    /** @return array<string, list<string>> */
    private static function reviewRule(): array
    {
        return ['review_on' => ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:'.now()->addYear()->toDateString()]];
    }
}
