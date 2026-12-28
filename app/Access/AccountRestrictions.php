<?php

namespace App\Access;

use App\Models\Role;
use App\Models\Transcription;
use App\Models\User;
use App\Support\Organization;
use Carbon\CarbonImmutable;
use EduKSX\Core\Access\ProcessingRestrictions;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Problem\ProblemException;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Eingeschränkte Bearbeitung eines Kontos (DB-Standard B13, Rollenkonzept E84): Die Daten bleiben liegen, werden aber
 * nicht weiter bearbeitet und auch von der Löschfrist nicht angerührt.
 *
 * Tabelle, Abfrage, Abweisung und die täglichen Läufe (Überprüfung fällig, Antrag verfallen) kommen aus eduksx/core.
 * Setzen und Aufheben verlangen dort Zuweisungen nach Schema 2, die dieses Modul noch nicht hat; hier stehen sie darum
 * mit denselben Regeln: eigenes Recht, Setzen wirkt sofort, Aufheben bestätigt eine zweite Person. Gibt es keine,
 * bestätigt das Schulpräsidium (E84 h, #29).
 */
final class AccountRestrictions
{
    public const RESOURCE = 'accounts';

    /** Wartefrist nach Vergabe der Rolle oder neuem Zugang, siehe {@see waitsUntil()}. */
    public const WAIT_DAYS = 7;

    /** Wartefrist des Schulpräsidiums und Sperre seines Wegs, nachdem jemand die Rolle «Datenschutz» verloren hat (E84 h). */
    public const AUTHORITY_DAYS = 30;

    /** Tage nach einer verpassten Überprüfung, ab denen auch das Schulpräsidium sie sieht. */
    public const ESCALATE_DAYS = 30;

    public const ABILITY = 'accounts.restrict_processing';

    /** Recht des Schulpräsidiums; wie {@see ABILITY} nie bei der Administration. */
    public const CONFIRM_ABILITY = 'accounts.confirm_lift';

    /** Hochgeladen wird oft erst einige Tage nach der Sitzung. */
    public const MEETING_DAYS = 14;

    private const WITHDRAWN = 'account.privacy_withdrawn';

    public static function applies(User $user): bool
    {
        return ProcessingRestrictions::isRestricted($user->organization_id, self::RESOURCE, $user->id);
    }

    /** @return list<string> Konten der Organisation mit Einschränkung */
    public static function ids(): array
    {
        return array_values(array_map(strval(...), self::rows()->pluck('record_id')->all()));
    }

    public static function isRestricted(string $accountId): bool
    {
        return self::rows()->where('record_id', $accountId)->exists();
    }

    /** Schreibzugriff abweisen und protokollieren; Seiten erhalten eine Meldung, die API einen Fehler nach Standard. */
    public static function assertWritable(User $account, User $actor, ?string $ability, bool $api = false): void
    {
        try {
            ProcessingRestrictions::assertWritableFor($account->organization_id, self::RESOURCE, $account->id, true, true, new Actor('user', $actor->id), $ability);
        } catch (ProblemException $e) {
            $message = $account->id === $actor->id
                ? 'Die Bearbeitung Ihres Kontos ist eingeschränkt. Sie können Ihre Daten lesen und herunterladen, aber nichts ändern.'
                : "Die Bearbeitung des Kontos «{$account->name}» ist eingeschränkt. Es lässt sich nicht ändern, zurücksetzen oder löschen.";
            throw $api ? ProblemException::common($e->status, $e->problemCode, $message) : new HttpResponseException(back()->with('error', $message));
        }
    }

    /**
     * Einschränken geht sofort. Alles andere darf erst, wer Rolle und Zugang seit einer Woche unverändert hat: Sonst könnte
     * die Administration Konten anlegen oder zurücksetzen und damit selbst aufheben oder die Rolle «Datenschutz» lahmlegen.
     */
    public static function waitsUntil(User $user): ?CarbonImmutable
    {
        $days = in_array(self::CONFIRM_ABILITY, $user->role->abilities(), true) ? self::AUTHORITY_DAYS : self::WAIT_DAYS;
        $last = DB::table(SecurityLog::table())->where('organization_id', $user->organization_id)->whereIn('action', ['account.created', 'account.role_changed', 'account.reset'])
            ->whereRaw("details->>'user_id' = ?", [$user->id])->max('occurred_at');
        $until = $last !== null ? CarbonImmutable::parse((string) $last, 'UTC')->addDays($days) : null;

        return $until?->isFuture() === true ? $until : null;
    }

    /** @param object{id: string|null, record_id: string} $row */
    private static function assertWaited(object $row, User $actor, string $action): void
    {
        $until = self::waitsUntil($actor);
        if ($until !== null) {
            self::refuse($action, $row->record_id, $actor, $row->id !== null ? 'lift' : 'user_id', 'Ihre Rolle oder Ihr Zugang ist neu. Das können Sie ab '.$until->setTimezone('Europe/Zurich')->format('d.m.Y, H.i').' Uhr.', $row->id);
        }
    }

    /** Konten, die über Rollen oder Einschränkungen bestimmen: Sie schränkt nur ein, wer nicht neu ist. */
    private static function isProtected(User $account): bool
    {
        return $account->isAdmin() || array_intersect([self::ABILITY, self::CONFIRM_ABILITY], $account->role->abilities()) !== [];
    }

    public static function restrict(User $account, User $actor, string $caseRef, string $reviewOn): void
    {
        if ($account->id === $actor->id) {
            self::refuse('restricted', $account->id, $actor, 'user_id', 'Das eigene Konto schränkt eine andere Person ein.');
        }
        if (self::isProtected($account)) {
            self::assertWaited((object) ['id' => null, 'record_id' => $account->id], $actor, 'restricted');
        }
        $id = (string) Str::uuid7();
        DB::transaction(function () use ($id, $account, $actor, $caseRef, $reviewOn): void {
            $now = self::now();
            $inserted = DB::table(ProcessingRestrictions::TABLE)->insertOrIgnore([
                'id' => $id, 'organization_id' => Organization::id(), 'resource' => self::RESOURCE, 'record_id' => $account->id,
                'case_ref' => $caseRef, 'review_on' => $reviewOn, 'restricted_by_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($inserted !== 1) {
                throw ValidationException::withMessages(['user_id' => 'Dieses Konto ist schon eingeschränkt.']);
            }
            self::log('restricted', $id, 'ok', $account->id, $actor, ['case_ref' => $caseRef, 'review_on' => $reviewOn]);
            self::noteWithdrawal($account);
        });
    }

    /** Überprüft und verlängert: Die Einschränkung endet nie von selbst. */
    public static function review(string $id, User $actor, string $reviewOn): void
    {
        self::change($id, $actor, 'reviewed', ['review_on' => $reviewOn], function (object $row) use ($actor, $reviewOn): array {
            self::assertWaited($row, $actor, 'reviewed');

            return ['review_on' => $reviewOn, 'review_reported_at' => null, 'escalated_at' => null];
        });
    }

    public static function requestLift(string $id, User $actor): void
    {
        self::change($id, $actor, 'lift_requested', [], function (object $row) use ($actor): array {
            self::assertWaited($row, $actor, 'lift_requested');
            if ($row->lift_requested_at !== null) {
                self::refuse('lift_requested', $row->record_id, $actor, 'lift', 'Die Aufhebung ist schon beantragt.', $row->id);
            }

            return ['lift_requested_by_id' => $actor->id, 'lift_requested_at' => self::now()];
        });
    }

    public static function confirmLift(string $id, User $actor): void
    {
        self::change($id, $actor, 'lift_confirmed', [], function (object $row) use ($actor): null {
            self::assertOpenRequest($row, $actor, 'lift_confirmed');
            self::assertWaited($row, $actor, 'lift_confirmed');
            if ($row->lift_requested_by_id === null || $row->lift_requested_by_id === $actor->id || $row->record_id === $actor->id) {
                self::refuse('lift_confirmed', $row->record_id, $actor, 'lift', 'Die Aufhebung bestätigt eine zweite Person mit der Rolle «Datenschutz».', $row->id);
            }

            return null;
        });
    }

    /**
     * Fehlt eine zweite Person mit der Rolle «Datenschutz», bestätigt das Schulpräsidium (E84 h): nur mit frischem zweitem
     * Faktor und nur, wenn in den letzten {@see AUTHORITY_DAYS} Tagen niemand die Rolle verloren hat.
     */
    public static function confirmLiftAsAuthority(string $id, User $actor): void
    {
        $authority = ['authority' => true];
        self::change($id, $actor, 'lift_confirmed', $authority, function (object $row) use ($actor, $authority): null {
            self::assertOpenRequest($row, $actor, 'lift_confirmed');
            self::assertWaited($row, $actor, 'lift_confirmed');
            $problem = $row->lift_requested_by_id === $actor->id || $row->record_id === $actor->id
                ? 'Diesen Antrag kann nur eine andere Person bestätigen.'
                : self::authorityBlock($row->lift_requested_by_id, $row->lift_requested_at);
            if ($problem !== null) {
                self::refuse('lift_confirmed', $row->record_id, $actor, 'lift', $problem, $row->id, $authority);
            }

            return null;
        });
    }

    /** Grund, aus dem das Schulpräsidium diesen Antrag zurzeit nicht bestätigt; null, wenn keiner. */
    public static function authorityBlock(?string $requesterId, ?string $requestedAt): ?string
    {
        // Den Verfall räumt der tägliche Lauf auf; hier gilt er auch, wenn dieser ausfällt
        $expired = CarbonImmutable::parse((string) $requestedAt, 'UTC')->addDays(ProcessingRestrictions::OPEN_DAYS)->isPast();
        if ($requesterId === null || $expired || ! self::holders(self::ABILITY)->whereKey($requesterId)->exists()) {
            return 'Der Antrag gilt nicht mehr. Eine Person mit der Rolle «Datenschutz» stellt ihn neu.';
        }
        // Wer gesperrt oder selbst eingeschränkt ist, kann nicht bestätigen und zählt darum nicht
        if (self::holders(self::ABILITY)->where('is_blocked', false)->whereKeyNot([$requesterId, ...self::ids()])->exists()) {
            return 'Eine zweite Person mit der Rolle «Datenschutz» bestätigt diesen Antrag. Sie sind nur zuständig, wenn es keine gibt.';
        }
        $withdrawn = DB::table(SecurityLog::table())->where('organization_id', Organization::id())->where('action', self::WITHDRAWN)
            ->where('occurred_at', '>', CarbonImmutable::now('UTC')->subDays(self::AUTHORITY_DAYS)->toDateTimeString())->exists();

        return $withdrawn ? 'Die Rolle «Datenschutz» hat sich in den letzten '.self::AUTHORITY_DAYS.' Tagen geändert. So lange können Sie nicht bestätigen. Eine zweite Person mit dieser Rolle kann es.' : null;
    }

    /**
     * Vor jedem Schritt aufrufen, der einer Person die Rolle «Datenschutz» nimmt oder sie an der Arbeit hindert. Sonst könnte
     * die Administration die zweite Person entfernen und so den Weg über das Schulpräsidium öffnen.
     */
    public static function noteWithdrawal(User $account): void
    {
        if (in_array(self::ABILITY, $account->role->abilities(), true)) {
            // ohne Konto: Der Eintrag liesse sonst auch ableiten, wer eingeschränkt wurde
            SecurityLog::record(self::WITHDRAWN, $account->organization_id);
        }
    }

    /** @return EloquentBuilder<User> Konten, deren Rolle dieses Recht hat, auch gesperrte */
    public static function holders(string $ability): EloquentBuilder
    {
        return User::query()->whereHas('role', fn (EloquentBuilder $q) => $q->where('role_key', '!=', Role::ADMIN)->whereHas('permissions', fn (EloquentBuilder $p) => $p->where('permission', $ability)));
    }

    /** Verpasste Überprüfungen; das Schulpräsidium sieht sie erst {@see ESCALATE_DAYS} Tage später. */
    public static function overdue(bool $authority): Builder
    {
        return self::rows()->where('review_on', '<=', now('Europe/Zurich')->subDays($authority ? self::ESCALATE_DAYS : 0)->toDateString());
    }

    /**
     * Hinweis auf der Startseite, nur Zahlen: nie, wessen Konto es betrifft.
     *
     * @return array{reviews: int, requests: int, href: string}|null
     */
    public static function notice(User $user): ?array
    {
        $abilities = $user->role->abilities();
        $authority = in_array(self::CONFIRM_ABILITY, $abilities, true);
        if (! $authority && ! in_array(self::ABILITY, $abilities, true)) {
            return null;
        }
        $requests = self::rows()->whereNotNull('lift_requested_at')->get(['lift_requested_by_id', 'lift_requested_at'])
            ->filter(fn (object $r): bool => $authority ? self::authorityBlock($r->lift_requested_by_id, $r->lift_requested_at) === null : $r->lift_requested_by_id !== null && $r->lift_requested_by_id !== $user->id);
        $notice = ['reviews' => self::overdue($authority)->count(), 'requests' => $requests->count(), 'href' => $authority ? '/aufhebungen' : '/einschraenkungen'];

        return $notice['reviews'] + $notice['requests'] > 0 ? $notice : null;
    }

    /** Antrag ablehnen oder den eigenen zurückziehen. */
    public static function rejectLift(string $id, User $actor): void
    {
        self::change($id, $actor, 'lift_rejected', [], function (object $row) use ($actor): array {
            self::assertOpenRequest($row, $actor, 'lift_rejected');
            if ($row->lift_requested_by_id !== $actor->id) {
                self::assertWaited($row, $actor, 'lift_rejected');
            }

            return ['lift_requested_by_id' => null, 'lift_requested_at' => null];
        });
    }

    /**
     * Sitzungen eines eingeschränkten Kontos rund um ein Datum, für den Widerruf einer teilnehmenden Person (#33). Nur Zeit
     * und Zustand, nie Titel oder Text; gesucht wird mit Datum und Geschäftsnummer.
     * Beides steht im Protokoll, damit niemand unbemerkt eine Liste der Nutzung anlegt.
     *
     * @return EloquentCollection<int, Transcription>
     */
    public static function meetings(string $id, User $actor, CarbonImmutable $day, string $caseRef): EloquentCollection
    {
        $row = self::rows()->where('id', $id)->first();
        abort_if($row === null, 404);
        self::assertWaited((object) ['id' => $id, 'record_id' => (string) $row->record_id], $actor, 'meetings_viewed');
        $found = Transcription::query()->withCount('conversations')->where('user_id', $row->record_id)->where('recording_kind', 'meeting')
            ->where('created_at', '>=', $day->utc())->where('created_at', '<', $day->addDays(self::MEETING_DAYS)->utc())->orderBy('created_at')->get();
        self::log('meetings_viewed', $id, 'ok', $row->record_id, $actor, ['withdrawal_ref' => $caseRef, 'meeting_date' => $day->toDateString(), 'count' => $found->count()]);

        return $found;
    }

    /**
     * Widerruf der Einwilligung zu einer Sitzung: löscht Aufnahme, Text und alle Unterhaltungen daraus. Die Einschränkung
     * gilt der Person des Kontos und steht dem Recht der Teilnehmenden nicht entgegen; sie bleibt bestehen.
     */
    public static function withdrawConsent(string $id, User $actor, string $transcriptionId, string $caseRef): void
    {
        $row = self::rows()->where('id', $id)->first();
        abort_if($row === null, 404);
        $entry = Transcription::query()->where('user_id', $row->record_id)->where('recording_kind', 'meeting')->findOrFail($transcriptionId);
        self::change($id, $actor, 'consent_withdrawn', ['transcription_id' => $entry->id, 'withdrawal_ref' => $caseRef, 'conversations' => $entry->conversations()->count()], function (object $row) use ($actor, $entry): array {
            self::assertWaited($row, $actor, 'consent_withdrawn');
            $entry->delete();

            return [];
        });
    }

    /** Vor dem Löschen eines Kontos: Verweise auf das Konto in Einschränkungen und Protokoll entfernen. */
    public static function forget(User $account): void
    {
        ProcessingRestrictions::forgetRecord($account->organization_id, self::RESOURCE, $account->id);
        ProcessingRestrictions::forget($account->id);
    }

    public static function rows(): Builder
    {
        return DB::table(ProcessingRestrictions::TABLE)->where('organization_id', Organization::id())->where('resource', self::RESOURCE);
    }

    /**
     * @param  array<string, string|bool|int>  $details
     * @param  \Closure(object{id: string, record_id: string, case_ref: string, lift_requested_by_id: string|null, lift_requested_at: string|null}): (array<string, mixed>|null)  $values  neue Werte; null hebt auf
     */
    private static function change(string $id, User $actor, string $action, array $details, \Closure $values): void
    {
        $refused = null;
        DB::transaction(function () use ($id, $actor, $action, $details, $values, &$refused): void {
            /** @var object{id: string, record_id: string, case_ref: string, lift_requested_by_id: string|null, lift_requested_at: string|null}|null $row */
            $row = self::rows()->where('id', $id)->lockForUpdate()->first();
            abort_if($row === null, 404);
            try {
                $new = $values($row);
            } catch (ValidationException $e) {
                $refused = $e;   // erst nach dem Abschluss werfen, sonst fehlt der abgewiesene Versuch im Protokoll

                return;
            }
            $query = self::rows()->where('id', $id);
            $new === null ? $query->delete() : $query->update($new + ['updated_at' => self::now()]);
            self::log($action, $id, 'ok', $row->record_id, $actor, ['case_ref' => $row->case_ref] + $details);
        });
        if ($refused !== null) {
            throw $refused;
        }
    }

    /** @param object{id: string, record_id: string, lift_requested_at: string|null} $row */
    private static function assertOpenRequest(object $row, User $actor, string $action): void
    {
        if ($row->lift_requested_at === null) {
            self::refuse($action, $row->record_id, $actor, 'lift', 'Es gibt keinen offenen Antrag auf Aufhebung. Laden Sie die Seite neu.', $row->id);
        }
    }

    /** @param array<string, string|bool|int> $details */
    private static function refuse(string $action, string $accountId, User $actor, string $field, string $message, ?string $id = null, array $details = []): never
    {
        self::log($action, $id, 'denied', $accountId, $actor, $details);

        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * Gleiche Aktionen und Angaben wie eduksx/core (Fristen: E93 b); das Konto steht als leerbare Angabe im Protokoll.
     *
     * @param  array<string, string|bool|int>  $details
     */
    private static function log(string $action, ?string $id, string $result, string $accountId, User $actor, array $details): void
    {
        SecurityLog::step('access.processing.'.$action, $id !== null ? ['type' => ProcessingRestrictions::TARGET, 'id' => $id] : null, $result, Organization::id(),
            ['resource' => self::RESOURCE] + $details, null, new Actor('user', $actor->id), ['name' => 'record', 'value' => self::RESOURCE.'/'.$accountId]);
    }

    private static function now(): string
    {
        return CarbonImmutable::now('UTC')->toDateTimeString();
    }
}
