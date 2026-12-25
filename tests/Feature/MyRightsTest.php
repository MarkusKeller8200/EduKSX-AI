<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Eigene Rollen und Rechte (#15, Architektur RO29). */
class MyRightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_own_role_with_its_current_rights(): void
    {
        $user = $this->signIn('staff');
        RolePermission::query()->where('role_id', $user->role_id)->where('permission', 'transcriptions.write')->delete();

        $rights = $this->get('/konto/rechte')->assertOk()->viewData('page')['props']['rights'];
        $this->assertSame([$user->role->name], array_column($rights['roles'], 'name'));
        $this->assertContains('Chat verwenden', $rights['roles'][0]['rights']);
        $this->assertNotContains('Transkription verwenden', $rights['roles'][0]['rights']);
        $this->assertNotContains('Verwaltung öffnen', $rights['roles'][0]['rights']);
    }

    public function test_other_roles_show_neither_rights_nor_people(): void
    {
        $this->signIn('staff');
        $rights = $this->get('/konto/rechte')->assertOk()->viewData('page')['props']['rights'];

        $expected = Role::query()->where('is_assignable', true)->where('role_key', '!=', 'staff')->orderBy('name')->pluck('name')->all();
        $this->assertSame($expected, array_column($rights['available'], 'name'));
        foreach ($rights['available'] as $role) {
            $this->assertSame(['name', 'description'], array_keys($role));
        }
    }

    public function test_administration_does_not_claim_the_rights_of_the_privacy_office(): void
    {
        $this->signInAdmin();
        $rights = $this->get('/konto/rechte')->assertOk()->viewData('page')['props']['rights']['roles'][0]['rights'];
        $this->assertContains('Verwaltung öffnen', $rights);
        $this->assertNotContains('Bearbeitung von Konten einschränken', $rights);
    }

    public function test_learners_see_only_their_own_role(): void
    {
        $this->signIn('learner');
        $rights = $this->get('/konto/rechte')->assertOk()->viewData('page')['props']['rights'];
        $this->assertCount(1, $rights['roles']);
        $this->assertSame([], $rights['available']);
    }

    public function test_needs_a_login(): void
    {
        $this->get('/konto/rechte')->assertRedirect('/anmelden');
    }
}
