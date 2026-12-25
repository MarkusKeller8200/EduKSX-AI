<?php

namespace App\Http\Controllers;

use App\Access\AccountRestrictions;
use App\Models\AiSetting;
use App\Models\Role;
use EduKSX\Core\Access\Abilities;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * «Meine Rollen und Rechte» (Architektur RO29, #15): nur die angemeldete Person. Die Form der Daten ist jene des Bausteins
 * `RightsOverview`. Der Core liefert sie erst in einer späteren Version und kennt die in EduKSX-AI änderbaren Rechte nicht;
 * bis dahin entstehen sie hier.
 */
class MyRightsController extends Controller
{
    /** Vorbereitet, aber nicht zuweisbar (AI8) */
    private const LEARNER = 'learner';

    public function __invoke(Request $request): Response
    {
        $user = $this->user($request);
        $settings = AiSetting::current();
        $labels = array_map(fn (array $ability): string => (string) $ability['label'], (array) config('eduksx.access.abilities'));
        $describe = fn (Role $role): array => ['name' => $role->name, 'description' => $role->description];
        $others = $user->role->role_key === self::LEARNER ? collect() : Role::query()->where('is_assignable', true)->whereKeyNot($user->role_id)->orderBy('name')->get();

        return Inertia::render('konto/rechte', [
            'rights' => [
                'session' => 'full',
                'organization' => $settings->display_name ? ['name' => $settings->display_name] : null,
                'basic_rights' => [],
                'access_role' => null,
                'roles' => [$describe($user->role) + [
                    'origin' => 'local', 'valid_from' => null, 'valid_until' => null,
                    // nur bekannte Rechte, in der Reihenfolge der Verwaltung
                    'rights' => array_values(array_intersect_key($labels, array_flip($user->role->abilities()), Abilities::all())),
                ]],
                'inactive' => [],
                'available' => array_values($others->map($describe)->all()),
                'assigned_by' => ['office' => 'module', 'contact' => $settings->email ? ['type' => 'email', 'value' => $settings->email] : null],
            ],
            'restricted' => AccountRestrictions::applies($user),
        ]);
    }
}
