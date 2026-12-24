<?php

namespace Tests\Feature;

use App\Models\Assistant;
use App\Models\DefaultModel;
use App\Models\LanguageModel;
use App\Models\Message;
use App\Models\ModelPreference;
use App\Models\UsageEvent;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Modelle pro Gruppe (#23), Wahl nach Zweck und «Auto» (#24), eigene Favoriten und Standardmodell (#25). */
class ModelChoiceTest extends TestCase
{
    use RefreshDatabase;

    /** Jede Anfrage wie im Betrieb mit einem frischen Gateway, das den Katalog neu liest. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function restrict(LanguageModel $model, User ...$members): UserGroup
    {
        $group = UserGroup::query()->create(['name' => 'Kurs '.$model->name]);
        Links::sync($group->members(), array_column($members, 'id'));
        $model->forceFill(['access_scope' => 'groups'])->save();
        Links::sync($model->groups(), [$group->id]);

        return $group;
    }

    /** @param array<string, mixed> $more
     * @return array<string, mixed> */
    private static function input(LanguageModel $model, array $more): array
    {
        return $more + ['name' => $model->name, 'model_identifier' => $model->model_identifier, 'purpose' => $model->purpose, 'capabilities' => ['text'], 'deployments' => [], 'lock_version' => $model->lock_version];
    }

    private function answeredBy(User $user, array $conversation = [], array $more = []): ?string
    {
        Http::fake(['*' => self::sse('Ja.')]);
        $conversation = $this->actingAs($user)->conversation($user, $conversation);
        $this->ask($conversation, 'Hallo', $more);

        return Message::query()->where('conversation_id', $conversation->id)->where('author_role', 'assistant')->sole()->model_label;
    }

    public function test_only_members_can_use_a_restricted_model(): void
    {
        $endpoint = $this->endpoint();
        $model = $this->model($endpoint, 'Kursmodell');
        $this->model($endpoint, 'Offen');
        $member = User::factory()->create();
        $this->restrict($model, $member);
        $outside = $this->signIn();
        Http::fake();

        $this->postJson('/api/v1/me/conversations', ['model_id' => $model->id])->assertStatus(422)->assertJsonPath('code', 'model_not_permitted');
        // schon gewählt, dann beschränkt: Auch die direkte Anfrage wird abgewiesen
        $conversation = $this->conversation($outside, ['model_id' => $model->id]);
        $this->patchJson("/api/v1/me/conversations/{$conversation->id}", ['model_id' => $model->id])->assertStatus(422);
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => 'Hallo'])->assertStatus(422)->assertJsonPath('code', 'model_not_permitted');
        Http::assertNothingSent();
        $this->assertSame('blocked', UsageEvent::query()->sole()->outcome);

        $choices = collect($this->getJson('/api/v1/org/models')->assertOk()->json('data'))->keyBy('name');
        $this->assertSame('Nur für bestimmte Gruppen freigegeben.', $choices['Kursmodell']['levels']['public']['reason']);
        $this->assertTrue($choices['Offen']['levels']['public']['allowed']);
        $this->assertSame('Offen', $this->answeredBy($outside));
        $this->assertSame('Kursmodell', $this->answeredBy($member, ['model_id' => $model->id]));
    }

    public function test_one_of_several_groups_is_enough_and_the_level_still_applies(): void
    {
        $model = $this->model($this->endpoint('ch_api', 'internal'));
        $user = $this->signIn();
        $this->restrict($model);
        $second = UserGroup::query()->create(['name' => 'Zweite']);
        Links::sync($second->members(), [$user->id]);
        Links::sync($model->groups(), [...$model->groups()->pluck('user_groups.id')->all(), $second->id]);
        $levels = $this->getJson('/api/v1/org/models')->json('data.0.levels');
        $this->assertTrue($levels['internal']['allowed']);
        $this->assertFalse($levels['confidential']['allowed']);
    }

    public function test_deleting_the_last_group_does_not_open_the_model(): void
    {
        $model = $this->model($this->endpoint());
        $user = User::factory()->create();
        $group = $this->restrict($model, $user);
        $this->signInAdmin();
        $this->delete("/admin/gruppen/{$group->id}")->assertRedirect();
        $this->actingAs($user);
        $this->assertFalse($this->getJson('/api/v1/org/models')->json('data.0.levels.public.allowed'));
    }

    public function test_administration_sets_and_removes_the_restriction(): void
    {
        $model = $this->model($this->endpoint());
        $group = UserGroup::query()->create(['name' => 'Kurs']);
        $this->signInAdmin();
        $this->put("/admin/modelle/{$model->id}", self::input($model, ['access_scope' => 'groups', 'group_ids' => []]))->assertSessionHasErrors('group_ids');
        $this->put("/admin/modelle/{$model->id}", self::input($model, ['access_scope' => 'groups', 'group_ids' => [$group->id]]))->assertSessionHasNoErrors();
        $this->assertSame([$group->id], $model->refresh()->groups->modelKeys());
        $this->put("/admin/modelle/{$model->id}", self::input($model, ['access_scope' => 'organization', 'group_ids' => [$group->id]]))->assertSessionHasNoErrors();
        $this->assertSame(['organization', 0], [$model->refresh()->access_scope, $model->groups()->count()]);
    }

    public function test_changed_groups_are_recorded_and_outdate_open_forms(): void
    {
        $model = $this->model($this->endpoint());
        $first = $this->restrict($model);
        $second = UserGroup::query()->create(['name' => 'Zweite']);
        $this->signInAdmin();
        $open = self::input($model->refresh(), ['access_scope' => 'groups', 'group_ids' => [$first->id]]);
        $this->put("/admin/modelle/{$model->id}", ['group_ids' => [$second->id]] + $open)->assertSessionHasNoErrors();
        $this->put("/admin/modelle/{$model->id}", $open);
        $this->assertSame([$second->id], $model->refresh()->groups->modelKeys());
        $this->assertStringContainsString($second->id, json_encode(DB::table('data_changes')->where('subject_id', $model->id)->get(), JSON_THROW_ON_ERROR));
    }

    public function test_assistant_with_a_restricted_model_is_locked_with_a_reason(): void
    {
        $model = $this->model($this->endpoint(), 'Kursmodell');
        $member = User::factory()->create();
        $this->restrict($model, $member);
        $assistant = Assistant::query()->create(['owner_id' => $member->id, 'name' => 'Helfer', 'model_id' => $model->id, 'protection_level' => 'internal', 'starters' => [], 'sharing_scope' => 'organization']);
        $this->signIn();
        $this->get('/assistenten')->assertInertia(fn ($page) => $page->where('assistants.0.locked', 'Verwendet das Modell «Kursmodell». Nur für bestimmte Gruppen freigegeben.'));
        $this->postJson('/api/v1/me/conversations', ['assistant_id' => $assistant->id])->assertStatus(422)->assertJsonPath('code', 'model_not_permitted');
        $this->post('/assistenten', ['name' => 'Eigener', 'protection_level' => 'internal', 'sharing_scope' => 'private', 'model_id' => $model->id])->assertSessionHasErrors('model_id');
        $this->actingAs($member)->postJson('/api/v1/me/conversations', ['assistant_id' => $assistant->id])->assertCreated();
        $this->assertSame('Kursmodell', $this->answeredBy($member, ['assistant_id' => $assistant->id]));
    }

    public function test_purpose_uses_the_capability_and_never_a_blocked_model(): void
    {
        $user = $this->signIn();
        $internal = $this->endpoint();
        $this->model($internal, 'Allgemein', ['text']);
        $this->model($internal, 'Langsam', ['text', 'reasoning']);
        $this->model($this->endpoint('ch_api', 'internal'), 'Flink', ['text', 'fast']);

        $this->assertSame('Langsam', $this->answeredBy($user, ['model_purpose' => 'reasoning']));
        $this->assertSame('Flink', $this->answeredBy($user, ['model_purpose' => 'fast']));
        $conversation = $this->conversation($user, ['model_purpose' => 'fast', 'protection_level' => 'confidential']);
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => 'x'])->assertStatus(422)->assertJsonPath('code', 'no_allowed_endpoint');
    }

    public function test_purpose_and_model_replace_each_other(): void
    {
        $this->signIn();
        $model = $this->model($this->endpoint());
        $id = $this->postJson('/api/v1/me/conversations', ['model_purpose' => 'fast'])->assertCreated()->assertJsonPath('data.model_purpose', 'fast')->json('data.id');
        $url = "/api/v1/me/conversations/{$id}";
        $this->patchJson($url, ['model_id' => $model->id])->assertOk()->assertJsonPath('data.model_purpose', null)->assertJsonPath('data.model_id', $model->id);
        $this->patchJson($url, ['model_id' => null, 'model_purpose' => 'text'])->assertOk()->assertJsonPath('data.model_id', null);
        $this->patchJson($url, ['model_id' => $model->id, 'model_purpose' => 'text'])->assertStatus(422);
    }

    public function test_auto_takes_a_model_that_sees_images(): void
    {
        $user = $this->signIn();
        $endpoint = $this->endpoint();
        $text = $this->model($endpoint, 'Allgemein');
        $this->model($endpoint, 'Bilder', ['text', 'vision']);
        DefaultModel::query()->create(['protection_level' => 'internal', 'model_id' => $text->id]);
        $image = $this->postJson('/api/v1/me/attachments', ['file' => UploadedFile::fake()->image('a.png', 5, 5)])->assertCreated()->json('data.id');

        Http::fake(['*' => self::sse('Ja.')]);
        $conversation = $this->conversation($user);
        $this->ask($conversation, 'Was ist das?', ['attachment_ids' => [$image]]);
        $this->ask($conversation, 'Und links?');
        $this->assertSame(['Bilder', 'Bilder'], $conversation->messages()->where('author_role', 'assistant')->pluck('model_label')->all());
        $this->assertSame('Allgemein', $this->answeredBy($user));
    }

    public function test_own_default_applies_when_allowed_otherwise_that_of_the_administration(): void
    {
        $user = $this->signIn();
        $house = $this->model($this->endpoint(), 'Haus');
        $own = $this->model($this->endpoint('ch_api', 'internal'), 'Eigenes');
        foreach (['internal', 'confidential'] as $level) {
            DefaultModel::query()->create(['protection_level' => $level, 'model_id' => $house->id]);
        }
        $this->put('/konto/modelle', ['favorite_ids' => [], 'default_id' => $own->id])->assertSessionHasNoErrors();
        $this->assertSame('Eigenes', $this->answeredBy($user));
        $this->assertSame('Haus', $this->answeredBy($user, ['protection_level' => 'confidential']));
        $this->restrict($own);
        $this->assertSame('Haus', $this->answeredBy($user));
    }

    public function test_favorites_come_first_in_their_order_and_belong_to_one_person(): void
    {
        $endpoint = $this->endpoint();
        [$a, $b, $c] = array_map(fn (string $n): LanguageModel => $this->model($endpoint, $n), ['A', 'B', 'C']);
        $names = fn (): array => array_column($this->getJson('/api/v1/org/models')->assertOk()->json('data'), 'name');
        $this->signIn();
        $this->put('/konto/modelle', ['favorite_ids' => [$c->id, $b->id], 'default_id' => $b->id])->assertSessionHasNoErrors();
        $this->assertSame(['C', 'B', 'A'], $names());
        $this->put('/konto/modelle', ['favorite_ids' => [$b->id, $c->id], 'default_id' => null])->assertSessionHasNoErrors();
        $this->assertSame(['B', 'C', 'A'], $names());
        $this->assertSame(0, ModelPreference::query()->where('is_default', true)->count());
        $this->signIn();
        $this->assertSame(['A', 'B', 'C'], $names());
        $this->restrict($a);
        $this->put('/konto/modelle', ['favorite_ids' => [$a->id], 'default_id' => null])->assertSessionHasErrors('favorite_ids');
    }

    public function test_switched_off_favorites_survive_saving_and_go_with_the_account(): void
    {
        $user = $this->signIn();
        [$a, $b] = [$this->model($this->endpoint(), 'A'), $this->model($this->endpoint(), 'B')];
        $this->put('/konto/modelle', ['favorite_ids' => [$a->id, $b->id], 'default_id' => $a->id])->assertSessionHasNoErrors();
        $a->forceFill(['is_enabled' => false])->save();
        $this->put('/konto/modelle', ['favorite_ids' => [$b->id], 'default_id' => null])->assertSessionHasNoErrors();
        $this->assertSame([$b->id, $a->id], ModelPreference::query()->orderBy('favorite_position')->pluck('model_id')->all());
        $this->assertSame($a->id, ModelPreference::query()->where('is_default', true)->sole()->model_id);
        $user->delete();
        $this->assertSame(0, ModelPreference::query()->count());
    }

    public function test_choice_needs_the_right(): void
    {
        $user = $this->signIn();
        $model = $this->model($this->endpoint());
        DB::table('role_permissions')->where('role_id', $user->role_id)->where('permission', 'models.choose')->delete();
        $this->get('/konto/modelle')->assertForbidden();
        $this->put('/konto/modelle', ['favorite_ids' => [$model->id]])->assertForbidden();
        $this->postJson('/api/v1/me/conversations', ['model_purpose' => 'fast'])->assertForbidden();
    }
}
