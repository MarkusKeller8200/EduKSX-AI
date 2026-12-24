<?php

namespace Tests\Feature;

use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\Role;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Konten: Anmeldung, Einrichtungslink, Sperre, Löschung (AI-F-15). */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_password(): void
    {
        $user = User::factory()->create();
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_second_factor_is_asked_when_set_up(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD])->assertRedirect('/anmelden/code');
        $this->assertGuest();
    }

    public function test_login_is_throttled_and_gives_no_hint_about_accounts(): void
    {
        $user = User::factory()->create();
        $known = $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->getSession()->get('errors')->all();
        $unknown = $this->post('/anmelden', ['email' => 'niemand@schule.example', 'password' => 'falsch'])->getSession()->get('errors')->all();
        $this->assertSame($known, $unknown);
        for ($i = 0; $i < 12; $i++) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD]);
        $this->assertGuest();
    }

    public function test_setup_link_works_once(): void
    {
        $this->signInAdmin();
        $role = Role::query()->where('role_key', 'staff')->sole();
        $response = $this->post('/admin/benutzer', ['name' => 'Nina Muster', 'email' => 'Nina.Muster@schule.example', 'role_id' => $role->id, 'group_ids' => []])->assertSessionHasNoErrors();
        $link = (string) $response->getSession()->get('setup_link');
        $this->post('/abmelden');
        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertOk();
        $input = ['password' => 'Regenbogen-Velo-17-Tisch', 'password_confirmation' => 'Regenbogen-Velo-17-Tisch'];
        $this->post($link, ['password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->post($link, $input)->assertRedirect('/anmelden');
        $this->post($link, $input)->assertForbidden();
        $this->post('/anmelden', ['email' => 'nina.muster@schule.example', 'password' => $input['password']]);
        $this->assertAuthenticated();
    }

    public function test_blocked_account_is_signed_out(): void
    {
        $user = $this->signIn();
        $this->get('/hilfe')->assertOk();
        $user->forceFill(['is_blocked' => true])->save();
        $this->get('/')->assertRedirect('/anmelden');
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD]);
        $this->assertGuest();
    }

    public function test_last_admin_stays(): void
    {
        $admin = $this->signInAdmin();
        $staff = Role::query()->where('role_key', 'staff')->sole();
        $this->put("/admin/benutzer/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role_id' => $staff->id, 'group_ids' => [], 'lock_version' => $admin->refresh()->lock_version])->assertSessionHasErrors();
        $this->assertSame('admin', $admin->refresh()->role->role_key);
        $this->delete("/admin/benutzer/{$admin->id}");
        $this->assertModelExists($admin);
    }

    public function test_deleting_an_account_keeps_shared_assistants(): void
    {
        $user = User::factory()->role('editor')->create();
        $this->conversation($user);
        foreach (['private', 'organization'] as $scope) {
            Assistant::query()->create(['owner_id' => $user->id, 'name' => $scope, 'protection_level' => 'internal', 'sharing_scope' => $scope, 'starters' => []]);
        }
        $admin = $this->signInAdmin();
        $this->delete("/admin/benutzer/{$user->id}")->assertRedirect('/admin/benutzer');
        $this->assertModelMissing($user);
        $this->assertSame(0, Conversation::query()->count());
        $this->assertSame([[$admin->id, 'organization']], Assistant::query()->get()->map(fn (Assistant $a): array => [$a->owner_id, $a->name])->all());
    }

    public function test_demo_login_does_not_exist_outside_the_demo(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_demo' => true])->save();
        $this->post("/anmelden/demo/{$user->id}")->assertNotFound();
        $this->assertGuest();
    }
}
