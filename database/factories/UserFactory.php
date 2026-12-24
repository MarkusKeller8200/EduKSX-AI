<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use App\Setup\BaseData;
use EduKSX\Core\Auth\Totp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> Erfundene Konten für Tests */
class UserFactory extends Factory
{
    public const PASSWORD = 'Nur-fuer-Tests-2026';

    protected $model = User::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => fake()->name(), 'email' => fake()->unique()->userName().'@schule.example', 'password' => self::PASSWORD, 'role_id' => fn () => self::roleId('staff')];
    }

    public function role(string $key): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId($key)]);
    }

    public function withTwoFactor(): static
    {
        return $this->afterCreating(fn (User $user) => $user->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => now()])->save());
    }

    private static function roleId(string $key): string
    {
        BaseData::install();

        return Role::query()->where('role_key', $key)->firstOrFail()->id;
    }
}
