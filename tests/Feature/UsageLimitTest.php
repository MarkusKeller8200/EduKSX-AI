<?php

namespace Tests\Feature;

use App\Chat\UsageLimits;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\DefaultModel;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Nutzungslimit pro Person und Gruppe (#26). Eine Antwort im Test verbraucht 19 Tokens (12 + 7). */
class UsageLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-24 09:07:00');   // 10.07 Uhr in Zürich
    }

    private function personal(?int $tokens, int $hours = 3): void
    {
        AiSetting::current()->forceFill(['usage_limit_tokens' => $tokens, 'usage_window_hours' => $hours])->save();
    }

    /** @param list<User> $members */
    private function group(string $name, ?int $limit, array $members): UserGroup
    {
        $group = UserGroup::query()->create(['name' => $name, 'usage_limit_tokens' => $limit]);
        Links::sync($group->members(), array_map(fn (User $u): string => $u->id, $members));

        return $group;
    }

    private function chat(User $user): Conversation
    {
        if (DefaultModel::query()->doesntExist()) {
            DefaultModel::query()->create(['protection_level' => 'internal', 'model_id' => $this->model($this->endpoint())->id]);
        }
        Http::fake(fn ($request, $options) => self::sse('Eine Lektion dauert 45 Minuten.')($request, $options));

        return $this->conversation($user);
    }

    public function test_limit_stops_the_chat_with_reason_and_time(): void
    {
        $user = $this->signIn();
        $this->personal(30);
        $conversation = $this->chat($user);
        $this->ask($conversation);
        $this->travel(20)->minutes();
        $this->ask($conversation);   // 19 < 30, die Antwort darf das Limit überschreiten

        $url = "/api/v1/me/conversations/{$conversation->id}";
        $response = $this->postJson("{$url}/messages", ['content' => 'Noch eine Frage'])->assertStatus(429)->assertJsonPath('code', 'usage_limit_reached');
        // erste Viertelstunde 10.00 bis 10.15, dazu 3 Stunden
        $this->assertSame('Ihr Nutzungslimit ist erreicht. Ab 13.15 Uhr geht es weiter.', $response->json('detail'));
        $this->assertSame((string) (168 * 60), $response->headers->get('Retry-After'));
        $this->postJson("{$url}/regenerate")->assertStatus(429);
        $this->assertSame(4, $conversation->messages()->count());

        Carbon::setTestNow('2026-12-24 12:15:00');
        $this->ask($conversation);
        $this->assertSame(6, $conversation->messages()->count());
    }

    public function test_a_reached_limit_is_not_logged_with_the_person(): void
    {
        $user = $this->signIn();
        $this->personal(10);
        $conversation = $this->chat($user);
        $this->ask($conversation);
        Exceptions::fake();
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => 'Frage'])->assertStatus(429);
        Exceptions::assertNothingReported();
    }

    public function test_without_a_limit_nothing_is_counted(): void
    {
        $user = $this->signIn();
        $this->group('Andere', 50, [User::factory()->create()]);
        $this->ask($this->chat($user));
        $this->assertDatabaseCount('usage_counters', 0);
        $this->get('/konto/daten')->assertInertia(fn ($page) => $page->where('usage.counted', false)->where('usage.limit', null));
    }

    public function test_counters_hold_only_person_quarter_hour_and_tokens_and_disappear(): void
    {
        $user = $this->signIn();
        $this->personal(1000, 1);
        $conversation = $this->chat($user);
        $this->ask($conversation);
        $this->ask($conversation);
        $row = (array) DB::table('usage_counters')->sole();
        $this->assertEqualsCanonicalizing(['id', 'organization_id', 'user_id', 'period_started_at', 'tokens'], array_keys($row));
        $this->assertSame(38, $row['tokens']);
        $this->assertTrue(Carbon::parse($row['period_started_at'])->equalTo('2026-12-24 09:00:00'));

        $this->travel(69)->minutes();
        UsageLimits::prune();
        $this->assertDatabaseCount('usage_counters', 0);

        $this->ask($conversation);
        $this->personal(null);
        UsageLimits::prune();
        $this->assertDatabaseCount('usage_counters', 0);
    }

    public function test_group_limit_counts_all_members_together(): void
    {
        [$anna, $ben] = [User::factory()->create(), User::factory()->create()];
        $others = User::factory()->count(3)->create()->all();
        $this->group('Lehrpersonen', 30, [$anna, $ben, ...$others]);
        // gesperrte Konten zählen nicht mit, sonst liesse sich eine kleine Gruppe damit auffüllen
        $this->group('Zu klein', 10, [$anna, $ben, ...array_slice($others, 0, 2), User::factory()->create(['is_blocked' => true])]);
        foreach ([$anna, $ben] as $user) {
            $this->actingAs($user);
            $this->ask($this->chat($user));
        }
        $response = $this->actingAs($anna)->postJson("/api/v1/me/conversations/{$this->conversation($anna)->id}/messages", ['content' => 'Frage'])->assertStatus(429);
        $this->assertStringStartsWith('Das gemeinsame Nutzungslimit der Gruppe «Lehrpersonen» ist erreicht. Ab 13.15 Uhr', $response->json('detail'));
        // die eigene Zahl, von der Gruppe nur der Name
        $this->get('/konto/daten')->assertInertia(fn ($page) => $page->where('usage.used', 19)->where('usage.groups', [['name' => 'Lehrpersonen', 'resumes_at' => '2026-12-24T12:15:00Z']]));
        $other = $this->signIn();
        $this->ask($this->chat($other));
    }

    public function test_stopped_answer_without_usage_is_estimated(): void
    {
        $user = $this->signIn();
        $this->personal(100000);
        $conversation = $this->chat($user);
        Http::swap(new Factory);
        Http::fake(fn ($request, $options) => self::streamed('data: '.json_encode(['choices' => [['delta' => ['content' => str_repeat('a', 300)]]]])."\n\n")($request, $options));
        $this->ask($conversation);
        $this->assertGreaterThanOrEqual(100, (int) DB::table('usage_counters')->sum('tokens'));
    }

    public function test_administration_sets_and_switches_off_limits(): void
    {
        $this->signIn();
        $this->get('/admin/nutzungslimit')->assertForbidden();
        $group = $this->group('Lehrpersonen', null, []);
        $this->signInAdmin();
        $save = fn (?int $person, ?int $limit, int $hours = 6) => $this->put('/admin/nutzungslimit', [
            'usage_limit_tokens' => $person, 'usage_window_hours' => $hours, 'groups' => [['id' => $group->id, 'limit' => $limit]], 'lock_version' => AiSetting::current()->lock_version,
        ]);
        $save(50000, 200000)->assertSessionHasNoErrors();
        $this->assertSame([50000, 6, 200000], [AiSetting::current()->usage_limit_tokens, AiSetting::current()->usage_window_hours, $group->refresh()->usage_limit_tokens]);
        $save(5, null)->assertSessionHasErrors('usage_limit_tokens');
        $save(null, null, 100)->assertSessionHasErrors('usage_window_hours');
        $save(null, null)->assertSessionHasNoErrors();
        $this->assertNull(AiSetting::current()->usage_limit_tokens);
        $this->assertNull($group->refresh()->usage_limit_tokens);
    }

    public function test_administration_never_sees_any_usage(): void
    {
        $users = User::factory()->count(5)->create()->all();
        $this->group('Gross', 1000, $users);
        UsageLimits::record($users[0], 98765432101);
        $admin = $this->signInAdmin();
        $this->get('/admin/nutzungslimit')->assertDontSee('98765432101')->assertInertia(fn ($page) => $page
            ->where('groups.0', fn ($g): bool => $g->keys()->sort()->values()->all() === ['id', 'limit', 'members', 'name']));
        $this->get("/admin/benutzer/{$users[0]->id}")->assertDontSee('98765432101');
        $this->get('/admin/systemzustand')->assertDontSee('98765432101');
        $this->actingAs($admin)->get('/konto/daten')->assertDontSee('98765432101');
    }
}
