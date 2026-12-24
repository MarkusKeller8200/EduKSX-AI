<?php

namespace App\Models;

use App\Access\AccountRestrictions;
use App\Models\Concerns\IsMainTable;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Federation\IdentityLinks;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Konto einer Person: lokales Login ist Standard (AN1), Passkey für Erwachsene (AN13), EduKSX-Ident als weiterer Anbieter.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $platform_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property string $role_id
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property bool $is_blocked
 * @property Carbon|null $created_at
 * @property bool $is_demo
 * @property Carbon|null $last_active_on
 * @property int $lock_version
 * @property Role $role
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, IsMainTable, RecordsDataChanges;

    protected $fillable = ['name', 'email', 'password', 'role_id'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'is_blocked' => 'boolean',
            'is_demo' => 'boolean',
            'last_active_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $user) => $user->email = mb_strtolower(trim($user->email)));
        static::deleted(function (self $user): void {
            AccountRestrictions::forget($user);
            Passkeys::forgetAccount($user->id);
            IdentityLinks::forgetAccount($user->id);
        });
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsToMany<UserGroup, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'user_group_members')->withPivot(['organization_id', 'created_at', 'created_by_id']);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role->role_key === Role::ADMIN;
    }

    /** Laravel-Merker «angemeldet bleiben» wird nicht verwendet (AN5). */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
