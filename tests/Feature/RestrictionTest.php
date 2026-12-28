<?php

namespace Tests\Feature;

use App\Access\AccountRestrictions;
use App\Access\AccountService;
use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\Role;
use App\Models\Transcription;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use Closure;
use EduKSX\Core\Access\ProcessingRestrictions;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Eingeschränkte Bearbeitung eines Kontos (#16, DB-Standard B13, Rollenkonzept E84). */
class RestrictionTest extends TestCase
{
    use RefreshDatabase;

    private function signInPrivacy(bool $fresh = true, string $role = 'privacy'): User
    {
        $this->flushSession();
        $user = User::factory()->role($role)->withTwoFactor()->create();
        $this->actingAs($user);
        $request = Request::create('/');
        $request->setLaravelSession($this->app['session.store']);
        $request->setUserResolver(fn (): User => $user);
        if ($fresh) {
            StepUp::confirmed($request);
        }
        $this->withSession(['login.second_factor' => $user->id] + $this->app['session.store']->all());

        return $user;
    }

    private function restrict(User $account): string
    {
        $this->signInPrivacy();
        $this->post('/einschraenkungen', ['user_id' => $account->id, 'case_ref' => 'DS-2026-031', 'review_on' => now()->addMonths(3)->toDateString()])->assertSessionHasNoErrors();

        return (string) DB::table('processing_restrictions')->where('record_id', $account->id)->value('id');
    }

    public function test_only_the_privacy_role_restricts_and_never_the_administration(): void
    {
        $account = User::factory()->create();
        $input = ['user_id' => $account->id, 'case_ref' => 'DS-1', 'review_on' => now()->addMonth()->toDateString()];
        $this->signInAdmin();
        $this->get('/einschraenkungen')->assertForbidden();
        $this->post('/einschraenkungen', $input)->assertForbidden();
        $role = Role::query()->where('role_key', 'staff')->sole();
        $this->put("/admin/rollen/{$role->id}", ['permissions' => ['accounts.restrict_processing'], 'lock_version' => $role->lock_version])->assertSessionHasErrors();
        $this->signIn();
        $this->get('/einschraenkungen')->assertForbidden();
        $this->signInPrivacy();
        $this->get('/einschraenkungen')->assertOk();
        $this->get('/admin/benutzer')->assertForbidden();
    }

    public function test_saving_the_matrix_keeps_the_fixed_right_of_the_privacy_role(): void
    {
        $this->signInAdmin();
        $role = Role::query()->where('role_key', 'privacy')->sole();
        $this->put("/admin/rollen/{$role->id}", ['permissions' => ['conversations.write'], 'lock_version' => $role->lock_version])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['conversations.write', 'accounts.restrict_processing'], $role->refresh()->abilities());
    }

    public function test_every_step_needs_a_fresh_second_factor(): void
    {
        $account = User::factory()->create();
        $this->signInPrivacy(false);
        $this->post('/einschraenkungen', ['user_id' => $account->id, 'case_ref' => 'DS-1', 'review_on' => now()->addMonth()->toDateString()])->assertSessionHasErrors('session');
        $this->assertDatabaseCount('processing_restrictions', 0);
    }

    public function test_input_is_checked_and_the_own_account_is_refused(): void
    {
        $account = User::factory()->create();
        $me = $this->signInPrivacy();
        $valid = ['user_id' => $account->id, 'case_ref' => 'DS-1', 'review_on' => now()->addMonth()->toDateString()];
        $this->post('/einschraenkungen', ['case_ref' => 'wegen Frau Muster'] + $valid)->assertSessionHasErrors('case_ref');
        $this->post('/einschraenkungen', ['review_on' => now()->addYears(2)->toDateString()] + $valid)->assertSessionHasErrors('review_on');
        $this->post('/einschraenkungen', ['user_id' => $me->id] + $valid)->assertSessionHasErrors('user_id');
        $this->post('/einschraenkungen', $valid)->assertSessionHasNoErrors();
        $this->post('/einschraenkungen', $valid)->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('processing_restrictions', 1);
    }

    public function test_a_restricted_person_reads_but_nothing_is_processed(): void
    {
        $account = User::factory()->create();
        $conversation = $this->conversation($account);
        $this->restrict($account);
        $before = $account->refresh()->last_active_on;

        $this->actingAs($account);
        $this->getJson("/api/v1/me/conversations/{$conversation->id}")->assertOk();
        $this->get('/konto/daten')->assertOk();
        $this->get('/konto/daten/export')->assertOk();
        foreach ([['post', "/api/v1/me/conversations/{$conversation->id}/messages"], ['post', '/api/v1/me/conversations'], ['patch', "/api/v1/me/conversations/{$conversation->id}"], ['delete', "/api/v1/me/conversations/{$conversation->id}"], ['post', '/api/v1/me/attachments']] as [$method, $uri]) {
            $this->json($method, $uri, ['content' => 'Frage', 'title' => 'Neu'])->assertForbidden()->assertJsonPath('code', 'processing_restricted');
        }
        $this->put('/konto/modelle', ['favorite_ids' => []])->assertSessionHas('error');
        $this->assertSame('Test', $conversation->refresh()->title);
        $this->assertEquals($before, $account->refresh()->last_active_on);
        $this->assertTrue(DB::table('security_events')->where('action', 'access.processing.write_refused')->exists());
        $this->post('/abmelden');
        $this->assertGuest();
    }

    public function test_the_administration_cannot_change_or_delete_but_block(): void
    {
        $account = User::factory()->create(['name' => 'Nina Muster']);
        $group = UserGroup::query()->create(['name' => 'Lehrpersonen']);
        $this->restrict($account);
        $this->flushSession();
        $this->signInAdmin();
        $this->put("/admin/benutzer/{$account->id}", ['name' => 'Anders', 'email' => $account->email, 'role_id' => $account->role_id, 'lock_version' => 1])->assertSessionHas('error');
        $this->delete("/admin/benutzer/{$account->id}")->assertSessionHas('error');
        $this->put("/admin/gruppen/{$group->id}", ['name' => 'Lehrpersonen', 'member_ids' => [$account->id], 'lock_version' => 1])->assertSessionHas('error');
        $this->assertSame('Nina Muster', $account->refresh()->name);
        $this->assertCount(0, $group->members()->get());
        $this->post("/admin/benutzer/{$account->id}/zuruecksetzen")->assertSessionHas('error');
        $this->assertNotNull($account->refresh()->password);
        $this->put("/admin/benutzer/{$account->id}/sperre", ['blocked' => true])->assertSessionMissing('error');
        $this->assertTrue($account->refresh()->is_blocked);
        $this->get("/admin/benutzer/{$account->id}")->assertInertia(fn ($page) => $page->where('account.restricted', true)->missing('account.case_ref'));
    }

    public function test_new_or_reset_holders_wait_before_lifting(): void
    {
        $id = $this->restrict(User::factory()->create());
        $url = "/einschraenkungen/{$id}/aufhebung";
        $new = $this->signInPrivacy();
        AccountService::log('account.role_changed', $new);
        $this->put($url, ['step' => 'request'])->assertSessionHasErrors('lift');
        $this->get('/einschraenkungen')->assertInertia(fn ($page) => $page->has('holders', 2)->where('holders', fn ($h): bool => $h->whereNotNull('waits_until')->pluck('id')->all() === [$new->id]));
        $this->signInPrivacy();
        $this->put($url, ['step' => 'request'])->assertSessionHasNoErrors();
        $reset = $this->signInPrivacy();
        AccountService::log('account.reset', $reset);
        $this->put($url, ['step' => 'confirm'])->assertSessionHasErrors('lift');
        $this->travel(8)->days();
        $this->flushSession();
        $this->assertNull(AccountRestrictions::waitsUntil($reset));
    }

    public function test_new_holders_restrict_at_once_but_never_those_who_decide(): void
    {
        $id = $this->restrict(User::factory()->create());
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'request'])->assertSessionHasNoErrors();
        [$holder, $admin, $teacher] = [User::factory()->role('privacy')->create(), User::factory()->role('admin')->create(), User::factory()->create()];
        $review = now()->addMonths(3)->toDateString();
        AccountService::log('account.created', $this->signInPrivacy());
        foreach ([$holder, $admin] as $account) {
            $this->post('/einschraenkungen', ['user_id' => $account->id, 'case_ref' => 'DS-1', 'review_on' => $review])->assertSessionHasErrors('user_id');
        }
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'reject'])->assertSessionHasErrors('lift');
        $this->put("/einschraenkungen/{$id}", ['review_on' => $review])->assertSessionHasErrors('lift');
        $this->assertDatabaseCount('processing_restrictions', 1);
        $this->post('/einschraenkungen', ['user_id' => $teacher->id, 'case_ref' => 'DS-1', 'review_on' => $review])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('processing_restrictions', 2);
        $this->restrict($admin);
        $this->assertDatabaseCount('processing_restrictions', 3);
    }

    public function test_shared_items_of_a_restricted_person_stay_unchanged(): void
    {
        $account = User::factory()->create();
        $assistant = Assistant::query()->create(['owner_id' => $account->id, 'name' => 'Elternbrief', 'instructions' => 'Kurz.', 'protection_level' => 'internal', 'sharing_scope' => 'organization', 'starters' => []]);
        $admin = User::factory()->role('admin')->create();
        $this->assertTrue($assistant->isEditableBy($admin));
        $this->restrict($account);
        $this->assertFalse($assistant->refresh()->isEditableBy($admin));
        $this->assertTrue($assistant->isVisibleTo($admin));
    }

    public function test_a_group_with_a_restricted_member_stays(): void
    {
        $account = User::factory()->create();
        $group = UserGroup::query()->create(['name' => 'Lehrpersonen']);
        Links::sync($group->members(), [$account->id]);
        $this->restrict($account);
        $this->flushSession();
        $this->signInAdmin();
        $this->delete("/admin/gruppen/{$group->id}")->assertSessionHas('error');
        $this->put("/admin/gruppen/{$group->id}", ['name' => 'Neuer Name', 'member_ids' => [$account->id], 'lock_version' => 1])->assertSessionMissing('error');
        $this->assertSame('Neuer Name', $group->refresh()->name);
    }

    public function test_retention_leaves_restricted_accounts_alone(): void
    {
        $account = User::factory()->create();
        $kept = $this->conversation($account, ['last_activity_at' => now()->subYears(2)]);
        $gone = $this->conversation(User::factory()->create(), ['last_activity_at' => now()->subYears(2)]);
        $this->restrict($account);
        $this->artisan('ai:loeschfristen')->assertSuccessful();
        $this->assertNotNull(Conversation::query()->find($kept->id));
        $this->assertNull(Conversation::query()->find($gone->id));
    }

    public function test_lifting_needs_a_second_person(): void
    {
        $account = User::factory()->create();
        $id = $this->restrict($account);
        $url = "/einschraenkungen/{$id}/aufhebung";
        $this->put($url, ['step' => 'confirm'])->assertSessionHasErrors('lift');
        $this->put($url, ['step' => 'request'])->assertSessionHasNoErrors();
        $this->put($url, ['step' => 'request'])->assertSessionHasErrors('lift');
        $this->put($url, ['step' => 'confirm'])->assertSessionHasErrors('lift');
        $this->assertDatabaseCount('processing_restrictions', 1);

        $this->signInPrivacy();
        $this->put($url, ['step' => 'reject'])->assertSessionHasNoErrors();
        $this->put($url, ['step' => 'request'])->assertSessionHasNoErrors();
        $this->signInPrivacy();
        $this->put($url, ['step' => 'confirm'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('processing_restrictions', 0);

        $log = DB::table('security_events')->where('action', 'like', 'access.processing.%')->orderBy('id')->get();
        $this->assertSame(['restricted', 'lift_confirmed', 'lift_requested', 'lift_requested', 'lift_confirmed', 'lift_rejected', 'lift_requested', 'lift_confirmed'], $log->map(fn (object $e): string => substr($e->action, 18))->all());
        $this->assertSame(['ok', 'denied', 'ok', 'denied', 'denied', 'ok', 'ok', 'ok'], $log->pluck('result')->all());
        $this->assertStringNotContainsString($account->name, (string) $log->toJson());
    }

    public function test_the_restricted_person_never_confirms_and_reviews_can_be_moved(): void
    {
        $account = User::factory()->role('privacy')->create();
        $id = $this->restrict($account);
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'request'])->assertSessionHasNoErrors();
        $date = now()->addMonths(6)->toDateString();
        $this->put("/einschraenkungen/{$id}", ['review_on' => $date])->assertSessionHasNoErrors();
        $this->assertSame($date, DB::table('processing_restrictions')->value('review_on'));
        $this->actingAs($account)->withSession(['login.second_factor' => $account->id]);
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'confirm']);
        $this->assertDatabaseCount('processing_restrictions', 1);
    }

    public function test_daily_runs_report_reviews_and_expire_requests(): void
    {
        $id = $this->restrict(User::factory()->create());
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'request']);
        $this->travel(4)->months();
        $this->assertSame(1, ProcessingRestrictions::reviewsDue());
        $this->assertSame(1, ProcessingRestrictions::expire());
        $this->signInPrivacy();
        $this->get('/einschraenkungen')->assertInertia(fn ($page) => $page->where('restrictions.0.due', true)->where('restrictions.0.lift_requested', false));
    }

    public function test_deleting_an_account_clears_the_reference_in_the_log(): void
    {
        $account = User::factory()->create();
        $id = $this->restrict($account);
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'request']);
        $this->signInPrivacy();
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'confirm']);
        $this->flushSession();
        $this->signInAdmin();
        $this->delete("/admin/benutzer/{$account->id}")->assertRedirect('/admin/benutzer');
        $this->assertNull(User::query()->find($account->id));
        $this->assertFalse(DB::table('security_events')->where('erasable_value', 'accounts/'.$account->id)->exists());
    }

    /** @return string Einschränkung mit Antrag; ausser der antragstellenden Person hat niemand die Rolle */
    private function requested(?User $account = null): string
    {
        $id = $this->restrict($account ?? User::factory()->create());
        $this->put("/einschraenkungen/{$id}/aufhebung", ['step' => 'request'])->assertSessionHasNoErrors();

        return $id;
    }

    public function test_the_president_confirms_when_there_is_no_second_person(): void
    {
        $account = User::factory()->create(['name' => 'Nora Niemand']);
        $id = $this->requested($account);
        $this->signInPrivacy(role: 'president');
        $page = $this->get('/aufhebungen')->assertOk()->assertInertia(fn ($page) => $page->has('requests', 1)->where('requests.0.case_ref', 'DS-2026-031')->where('requests.0.problem', null)->missing('requests.0.name'));
        $this->assertStringNotContainsString('Nora Niemand', (string) $page->getContent());
        $this->assertStringNotContainsString($account->id, (string) $page->getContent());
        $this->put("/aufhebungen/{$id}")->assertSessionHasNoErrors();
        $this->assertDatabaseCount('processing_restrictions', 0);
        $log = DB::table('security_events')->where('action', 'access.processing.lift_confirmed')->sole();
        $this->assertTrue(json_decode($log->details, true)['authority']);
        $this->assertDatabaseHas('security_events', ['action' => 'access.processing.authority_viewed']);
    }

    public function test_the_president_is_refused_while_a_second_person_exists(): void
    {
        $id = $this->requested();
        $second = User::factory()->role('privacy')->create();
        $this->signInPrivacy(role: 'president');
        $this->get('/aufhebungen')->assertInertia(fn ($page) => $page->where('requests.0.problem', fn (string $p): bool => str_starts_with($p, 'Eine zweite Person')));
        $this->put("/aufhebungen/{$id}")->assertSessionHasErrors('lift');
        // selbst eingeschränkt kann die zweite Person nicht bestätigen; die Einschränkung sperrt den Weg aber 30 Tage
        $this->restrict($second);
        DB::table('users')->where('id', DB::table('processing_restrictions')->where('record_id', $second->id)->value('restricted_by_id'))->update(['is_blocked' => true]);
        $row = DB::table('processing_restrictions')->where('id', $id)->first();
        $this->assertStringContainsString('in den letzten 30 Tagen geändert', (string) AccountRestrictions::authorityBlock($row->lift_requested_by_id, $row->lift_requested_at));
        $this->travel(31)->days();
        $this->assertStringContainsString('gilt nicht mehr', (string) AccountRestrictions::authorityBlock($row->lift_requested_by_id, $row->lift_requested_at));
        $row->lift_requested_at = now()->toDateTimeString();
        $this->assertNull(AccountRestrictions::authorityBlock($row->lift_requested_by_id, $row->lift_requested_at));
        User::query()->whereKey($row->lift_requested_by_id)->update(['role_id' => Role::query()->where('role_key', 'staff')->value('id')]);
        $this->assertStringContainsString('gilt nicht mehr', (string) AccountRestrictions::authorityBlock($row->lift_requested_by_id, $row->lift_requested_at));
    }

    #[DataProvider('withdrawals')]
    public function test_the_administration_cannot_open_the_way_by_removing_the_second_person(string $method, string $path, array $data): void
    {
        $id = $this->requested();
        $second = User::factory()->role('privacy')->create(['name' => 'Zweite Person', 'email' => 'zweite@schule.example']);
        $this->flushSession();
        $this->signInAdmin();
        $data = array_map(fn (mixed $v): mixed => $v === 'staff' ? Role::query()->where('role_key', 'staff')->value('id') : $v, $data) + ['lock_version' => $second->refresh()->lock_version];
        $this->call($method, "/admin/benutzer/{$second->id}{$path}", $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull(DB::table('security_events')->where('action', 'account.privacy_withdrawn')->sole()->details);
        $this->signInPrivacy(role: 'president');
        $this->put("/aufhebungen/{$id}")->assertSessionHasErrors('lift');
        $this->assertDatabaseCount('processing_restrictions', 1);
    }

    /** @return array<string, array{string, string, array<string, mixed>}> */
    public static function withdrawals(): array
    {
        return [
            'sperren' => ['PUT', '/sperre', ['blocked' => true]],
            'Rolle ändern' => ['PUT', '', ['name' => 'Zweite Person', 'email' => 'zweite@schule.example', 'role_id' => 'staff']],
            'löschen' => ['DELETE', '', []],
        ];
    }

    public function test_only_a_settled_president_with_a_fresh_factor_confirms(): void
    {
        $id = $this->requested();
        $this->put("/aufhebungen/{$id}")->assertForbidden();
        $this->flushSession();
        $this->signInAdmin();
        $this->get('/aufhebungen')->assertForbidden();
        $this->put("/aufhebungen/{$id}")->assertForbidden();
        $this->signInPrivacy(false, 'president');
        $this->put("/aufhebungen/{$id}")->assertSessionHasErrors('session');
        $new = $this->signInPrivacy(role: 'president');
        AccountService::log('account.created', $new);
        $this->put("/aufhebungen/{$id}")->assertSessionHasErrors('lift');
        $this->get('/einschraenkungen')->assertForbidden();
        $this->assertTrue(AccountRestrictions::waitsUntil($new)?->greaterThan(now()->addDays(29)));
        $this->assertDatabaseCount('processing_restrictions', 1);
    }

    public function test_the_president_never_confirms_for_the_own_account(): void
    {
        $president = $this->signInPrivacy(role: 'president');
        $id = $this->requested($president);
        $this->expectException(ValidationException::class);
        AccountRestrictions::confirmLiftAsAuthority($id, $president);
    }

    public function test_overdue_reviews_are_shown_without_a_name(): void
    {
        $this->restrict(User::factory()->create(['name' => 'Nora Niemand']));
        $notice = fn (int $reviews, int $requests, string $href): Closure => fn ($page) => $page->where('restrictionNotice', ['reviews' => $reviews, 'requests' => $requests, 'href' => $href]);
        $this->get('/')->assertInertia(fn ($page) => $page->where('restrictionNotice', null));
        $this->travelTo(now()->addMonths(3)->addDay());
        $this->signInPrivacy();
        $this->assertStringNotContainsString('Nora Niemand', (string) $this->get('/')->assertInertia($notice(1, 0, '/einschraenkungen'))->getContent());
        $this->signInPrivacy(role: 'president');
        $this->get('/')->assertInertia(fn ($page) => $page->where('restrictionNotice', null));
        $this->travel(31)->days();
        $this->signInPrivacy(role: 'president');
        $this->get('/')->assertInertia($notice(1, 0, '/aufhebungen'));
        $this->get('/aufhebungen')->assertInertia(fn ($page) => $page->has('overdue', 1)->where('overdue.0.case_ref', 'DS-2026-031'));
        $this->signIn();
        $this->get('/')->assertInertia(fn ($page) => $page->where('restrictionNotice', null));
    }

    /** @param array<string, mixed> $more */
    private function recording(User $account, array $more = []): Transcription
    {
        $entry = Transcription::query()->create(array_diff_key($more, ['created_at' => 1]) + ['user_id' => $account->id, 'title' => 'Geheimer Titel', 'recording_kind' => 'meeting', 'protection_level' => 'internal', 'status' => 'done', 'mime_type' => 'audio/wav', 'size_bytes' => 5, 'content' => 'Geheimer Text', 'endpoint_label' => 'GPU-Server', 'consent_confirmed_at' => now(), 'consent_text_version' => '2', 'concerns_individuals' => false]);
        $entry->forceFill(['created_at' => $more['created_at'] ?? now()])->saveQuietly();

        return $entry;
    }

    public function test_a_withdrawn_consent_deletes_the_meeting_without_showing_it(): void
    {
        $account = User::factory()->create();
        $day = now('Europe/Zurich')->subDays(20)->startOfDay();
        $meeting = $this->recording($account, ['created_at' => $day->copy()->addDays(3)->utc()]);
        $this->conversation($account, ['transcription_id' => $meeting->id]);
        $this->recording($account, ['created_at' => $day->copy()->addDays(15)->utc()]);
        $dictation = $this->recording($account, ['recording_kind' => 'dictation', 'created_at' => $day->copy()->addDay()->utc()]);
        $foreign = $this->recording(User::factory()->create(), ['created_at' => $day->copy()->addDay()->utc()]);
        $id = $this->restrict($account);
        $url = "/einschraenkungen/{$id}/widerruf";

        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('widerruf')->where('meetings', null));
        $this->get($url.'?datum='.$day->toDateString())->assertRedirect($url)->assertSessionHasErrors('geschaeft');
        $this->get($url.'?geschaeft=DS-2026-032&datum='.$day->toDateString())->assertOk()->assertDontSee('Geheimer')
            ->assertInertia(fn ($page) => $page->has('meetings', 1)->where('meetings.0.id', $meeting->id)->where('meetings.0.conversations', 1));
        $this->delete("{$url}/{$meeting->id}", ['case_ref' => 'wegen Frau Muster'])->assertSessionHasErrors('case_ref');
        foreach ([$dictation, $foreign] as $other) {
            $this->delete("{$url}/{$other->id}", ['case_ref' => 'DS-2026-032'])->assertNotFound();
        }
        $this->delete("{$url}/{$meeting->id}", ['case_ref' => 'DS-2026-032'])->assertRedirect('/einschraenkungen')->assertSessionHasNoErrors();

        $this->assertModelMissing($meeting);
        $this->assertSame(0, Conversation::query()->count());
        $this->assertSame(3, Transcription::query()->count());
        $this->assertDatabaseHas('processing_restrictions', ['id' => $id]);
        $details = (array) json_decode((string) DB::table(SecurityLog::table())->where('action', 'access.processing.consent_withdrawn')->sole()->details, true);
        $this->assertSame(['DS-2026-032', $meeting->id], [$details['withdrawal_ref'], $details['transcription_id']]);
    }

    public function test_the_withdrawal_needs_the_role_and_a_fresh_second_factor(): void
    {
        $account = User::factory()->create();
        $meeting = $this->recording($account);
        $id = $this->restrict($account);
        $url = "/einschraenkungen/{$id}/widerruf";
        $this->signInAdmin();
        $this->get($url)->assertForbidden();
        $this->delete("{$url}/{$meeting->id}", ['case_ref' => 'DS-1'])->assertForbidden();
        AccountService::log('account.created', $this->signInPrivacy());
        $this->get($url.'?geschaeft=DS-1&datum='.now()->toDateString())->assertRedirect($url)->assertSessionHasErrors('lift');
        $this->signInPrivacy(false);
        $this->delete("{$url}/{$meeting->id}", ['case_ref' => 'DS-1'])->assertSessionHasErrors('session');
        $this->assertModelExists($meeting);
    }
}
