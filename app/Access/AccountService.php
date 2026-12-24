<?php

namespace App\Access;

use App\Http\Controllers\KnowledgeController;
use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\KnowledgeCollection;
use App\Models\MessageAttachment;
use App\Models\Role;
use App\Models\Transcription;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** Konten sperren, zurücksetzen und löschen; mindestens eine Administration bleibt immer aktiv. */
final class AccountService
{
    private const LINK_HOURS = 72;

    /** Gilt einmal: Der Link enthält einen Prüfwert des heutigen Passworts und verfällt mit dessen Änderung. */
    public static function setupLink(User $user): string
    {
        return URL::temporarySignedRoute('password.setup', now()->addHours(self::LINK_HOURS), ['user' => $user->id, 'stand' => self::stamp($user)]);
    }

    public static function stamp(User $user): string
    {
        return substr(hash_hmac('sha256', $user->id.'|'.$user->password.'|'.$user->lock_version, (string) config('app.key')), 0, 32);
    }

    public static function block(User $user, bool $blocked): void
    {
        DB::transaction(function () use ($user, $blocked): void {
            if ($blocked) {
                self::assertNotLastAdmin($user);
                AccountRestrictions::noteWithdrawal($user);
            }
            $user->forceFill(['is_blocked' => $blocked])->save();
        });
        if ($blocked) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        self::log($blocked ? 'account.blocked' : 'account.unblocked', $user);
    }

    public static function reset(User $user): void
    {
        DB::transaction(function () use ($user): void {
            AccountRestrictions::noteWithdrawal($user);
            $user->forceFill(['password' => null, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
            Passkeys::forgetAccount($user->id);
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });
        self::log('account.reset', $user);
    }

    /** Unterhaltungen und Privates löschen, Freigegebenes geht an $heir: Andere arbeiten damit weiter. */
    public static function delete(User $user, User $heir): void
    {
        self::log('account.deleted', $user);
        $files = MessageAttachment::query()->where('user_id', $user->id)->whereNull('message_id')->get();
        DB::transaction(function () use ($user, $heir): void {
            self::assertNotLastAdmin($user);
            AccountRestrictions::noteWithdrawal($user);
            Assistant::query()->where('owner_id', $user->id)->where('sharing_scope', '!=', 'private')->get()->each(fn (Assistant $a) => $a->forceFill(['owner_id' => $heir->id])->save());
            KnowledgeCollection::query()->where('owner_id', $user->id)->where('sharing_scope', '!=', 'private')->get()->each(fn (KnowledgeCollection $c) => $c->forceFill(['owner_id' => $heir->id])->save());
            Assistant::query()->where('owner_id', $user->id)->get()->each(fn (Assistant $a) => $a->delete());
            KnowledgeCollection::query()->where('owner_id', $user->id)->get()->each(fn (KnowledgeCollection $c) => KnowledgeController::delete($c));
            Transcription::query()->where('user_id', $user->id)->get()->each(fn (Transcription $t) => $t->delete());
            Conversation::query()->where('user_id', $user->id)->get()->each(fn (Conversation $c) => $c->delete());
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });
        $files->each(fn (MessageAttachment $a) => $a->delete());
    }

    public static function assertNotLastAdmin(User $user): void
    {
        if (! $user->isAdmin() || $user->is_blocked) {
            return;
        }
        // Sperre auf der Rolle: Zwei Personen können sich nicht gleichzeitig gegenseitig entfernen
        Role::query()->whereKey($user->role_id)->lockForUpdate()->first();
        if (! User::query()->where('role_id', $user->role_id)->where('is_blocked', false)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['role_id' => 'Das ist die letzte aktive Administration. Geben Sie zuerst einer anderen Person diese Rolle.']);
        }
    }

    public static function log(string $action, User $user): void
    {
        SecurityLog::record($action, $user->organization_id, ['user_id' => $user->id]);
    }
}
