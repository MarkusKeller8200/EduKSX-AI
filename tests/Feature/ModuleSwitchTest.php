<?php

namespace Tests\Feature;

use App\Support\Organization;
use EduKSX\Core\Platform\IdentModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modulwechsel in der Kopfzeile (#15): Liste aus Ident, sonst aus der Konfiguration. */
class ModuleSwitchTest extends TestCase
{
    use RefreshDatabase;

    private const FLOW = ['module' => 'flow', 'name' => 'EduKSX-Flow', 'url' => 'https://flow.schule.example'];

    public function test_the_configured_modules_are_shown_after_signing_in(): void
    {
        config(['eduksx.modules' => [self::FLOW, ['module' => 'intranet', 'name' => 'Intranet', 'url' => 'http://intranet.schule.example']]]);
        $this->get('/hilfe')->assertInertia(fn ($page) => $page->where('modules', []));
        $this->signIn();
        $this->get('/')->assertInertia(fn ($page) => $page->where('modules', [['key' => 'flow', 'name' => 'EduKSX-Flow', 'url' => 'https://flow.schule.example']]));
    }

    public function test_the_list_from_ident_goes_first_but_only_for_this_organization(): void
    {
        config(['eduksx.modules' => [self::FLOW]]);
        $this->signIn();
        $list = [['module' => 'ident', 'name' => 'EduKSX-Ident', 'url' => 'https://ident.schule.example']];
        $this->withSession([IdentModules::SESSION => ['organization' => hash('sha256', strtolower(Organization::id())), 'modules' => $list]]);
        $this->get('/')->assertInertia(fn ($page) => $page->has('modules', 1)->where('modules.0.key', 'ident'));
        $this->withSession([IdentModules::SESSION => ['organization' => hash('sha256', 'andere'), 'modules' => $list]]);
        $this->get('/')->assertInertia(fn ($page) => $page->has('modules', 1)->where('modules.0.key', 'flow'));
    }
}
