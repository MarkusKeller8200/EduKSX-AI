<?php

namespace App\Chat;

use App\Models\AiSetting;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Organization;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nutzungslimit in einem gleitenden Zeitfenster (#26): je Person und je Gruppe (alle Mitglieder zusammen).
 *
 * Gezählt werden nur Tokens je Person und Viertelstunde, ohne Unterhaltung, Modell oder Inhalt, und nur solange ein
 * Limit für die Person gilt. Was aus dem Fenster fällt, wird gelöscht. Die Verwaltung sieht nur die Limits, keinen
 * Verbrauch: Auch die Summe einer Gruppe verriete einzelne Personen, wenn man die Gruppe passend zusammenstellt.
 */
final class UsageLimits
{
    public const WINDOWS = [1, 3, 6, 12, 24];

    /** Ein Gruppenlimit wirkt erst ab so vielen nicht gesperrten Mitgliedern: In kleineren verriete schon die Sperre, wer wie viel braucht. */
    public const MIN_GROUP = 5;

    private const PERIOD_MINUTES = 15;

    /** @throws ProblemException mit Grund und Zeitpunkt, ab dem es weitergeht */
    public static function assertAvailable(User $user): void
    {
        $status = self::status($user);
        $reached = array_filter([
            $status['resumes_at'] !== null ? ['Ihr Nutzungslimit ist erreicht', $status['resumes_at']] : null,
            ...array_map(fn (array $g): array => ["Das gemeinsame Nutzungslimit der Gruppe «{$g['name']}» ist erreicht", $g['resumes_at']], $status['groups']),
        ]);
        if ($reached === []) {
            return;
        }
        // gelten mehrere Limits, zählt das letzte, das wieder Platz hat
        usort($reached, fn (array $a, array $b): int => $b[1] <=> $a[1]);
        [$reason, $at] = $reached[0];
        $local = $at->copy()->setTimezone('Europe/Zurich');
        $when = ($local->isSameDay(now('Europe/Zurich')) ? '' : $local->format('d.m.Y').' um ').$local->format('H.i').' Uhr';

        throw new ProblemException(429, 'usage_limit_reached', "{$reason}. Ab {$when} geht es weiter.", ['Retry-After' => (string) max(1, (int) ceil(now()->diffInSeconds($at)))]);
    }

    /**
     * Stand für die Person selbst; von Gruppen nur, ob ihr Limit erreicht ist.
     *
     * @return array{counted: bool, limit: int|null, used: int, window_hours: int, resumes_at: Carbon|null, groups: list<array{name: string, resumes_at: Carbon}>}
     */
    public static function status(User $user): array
    {
        $settings = AiSetting::current();
        $own = self::periods($settings->usage_window_hours)->where('user_id', $user->id);
        $limit = $settings->usage_limit_tokens;
        $groups = [];
        foreach (self::groupsOf($user) as $group) {
            $at = self::resumesAt(self::ofGroup($group, $settings->usage_window_hours), (int) $group->usage_limit_tokens, $settings->usage_window_hours);
            if ($at !== null) {
                $groups[] = ['name' => $group->name, 'resumes_at' => $at];
            }
        }

        return [
            'counted' => self::applies($user), 'limit' => $limit, 'used' => (int) $own->clone()->sum('tokens'), 'window_hours' => $settings->usage_window_hours,
            'resumes_at' => $limit !== null ? self::resumesAt($own, $limit, $settings->usage_window_hours) : null, 'groups' => $groups,
        ];
    }

    public static function record(User $user, int $tokens): void
    {
        self::prune();
        if ($tokens <= 0 || ! self::applies($user)) {
            return;
        }
        DB::table('usage_counters')->upsert([
            'organization_id' => Organization::id(), 'user_id' => $user->id, 'tokens' => $tokens,
            'period_started_at' => now()->startOfMinute()->subMinutes(now()->minute % self::PERIOD_MINUTES),
        ], ['user_id', 'period_started_at'], ['tokens' => DB::raw('usage_counters.tokens + excluded.tokens')]);
    }

    /** Alles ausserhalb des Fensters löschen, ohne Limit alles. Läuft bei jeder Antwort und stündlich. */
    public static function prune(): void
    {
        $settings = AiSetting::current();
        $active = $settings->usage_limit_tokens !== null || UserGroup::query()->whereNotNull('usage_limit_tokens')->exists();
        DB::table('usage_counters')->where('organization_id', Organization::id())
            ->when($active, fn (Builder $q) => $q->where('period_started_at', '<=', self::cutoff($settings->usage_window_hours)))->delete();
    }

    private static function applies(User $user): bool
    {
        return AiSetting::current()->usage_limit_tokens !== null || self::groupsOf($user)->isNotEmpty();
    }

    /** @return Collection<int, UserGroup> Gruppen der Person mit wirksamem Limit */
    private static function groupsOf(User $user): Collection
    {
        return $user->groups()->whereNotNull('usage_limit_tokens')->whereHas('members', fn (EloquentBuilder $q) => $q->where('is_blocked', false), '>=', self::MIN_GROUP)->orderBy('name')->get();
    }

    private static function periods(int $hours): Builder
    {
        return DB::table('usage_counters')->where('organization_id', Organization::id())->where('period_started_at', '>', self::cutoff($hours));
    }

    private static function ofGroup(UserGroup $group, int $hours): Builder
    {
        return self::periods($hours)->whereIn('user_id', DB::table('user_group_members')->where('user_group_id', $group->id)->select('user_id'));
    }

    /** Eine Viertelstunde zählt, bis auch ihre letzte Minute aus dem Fenster ist. */
    private static function cutoff(int $hours): Carbon
    {
        return now()->subHours($hours)->subMinutes(self::PERIOD_MINUTES);
    }

    /** Zeitpunkt, ab dem die Summe wieder unter dem Limit liegt; null, wenn es nicht erreicht ist. */
    private static function resumesAt(Builder $periods, int $limit, int $hours): ?Carbon
    {
        $rows = $periods->clone()->groupBy('period_started_at')->orderBy('period_started_at')->selectRaw('period_started_at, sum(tokens) as total')->get();
        $sum = (int) $rows->sum(fn (object $r): int => (int) $r->total);
        if ($sum < $limit) {
            return null;
        }
        $at = now();
        foreach ($rows as $row) {
            $sum -= (int) $row->total;
            $at = Carbon::parse($row->period_started_at)->addHours($hours)->addMinutes(self::PERIOD_MINUTES);
            if ($sum < $limit) {
                break;
            }
        }

        return $at;
    }
}
