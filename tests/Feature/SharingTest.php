<?php

namespace Tests\Feature;

use App\Models\Assistant;
use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/** Assistenten und Wissen: anlegen, freigeben, sehen (AI-F-08 bis AI-F-12, AI-P-06). */
class SharingTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $more
     * @return array<string, mixed> */
    private static function assistantInput(array $more = []): array
    {
        return $more + ['name' => 'Elternbrief', 'symbol' => null, 'description' => '', 'instructions' => 'Schreibe kurz.', 'protection_level' => 'internal', 'web_search' => false, 'starters' => ['Einladung'], 'sharing_scope' => 'private', 'collection_ids' => [], 'group_ids' => []];
    }

    public function test_staff_may_create_but_not_share(): void
    {
        $user = $this->signIn();
        $this->post('/assistenten', self::assistantInput())->assertRedirect();
        $this->assertSame($user->id, Assistant::query()->sole()->owner_id);
        $this->post('/assistenten', self::assistantInput(['sharing_scope' => 'organization']))->assertForbidden();
        $this->post('/wissen', ['name' => 'Haus', 'protection_level' => 'internal', 'sharing_scope' => 'organization'])->assertForbidden();
        $this->assertSame(1, Assistant::query()->count());
    }

    public function test_group_share_reaches_only_the_group(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $group = UserGroup::query()->create(['name' => 'Team']);
        Links::sync($member->groups(), [$group->id]);
        $this->signIn('editor');
        $this->post('/assistenten', self::assistantInput(['sharing_scope' => 'groups', 'group_ids' => [$group->id]]))->assertSessionHasNoErrors();
        $assistant = Assistant::query()->sole();

        $this->assertTrue($assistant->isVisibleTo($member));
        $this->assertFalse($assistant->isVisibleTo($other));
        $this->actingAs($member)->postJson('/api/v1/me/conversations', ['assistant_id' => $assistant->id])->assertCreated();
        $this->actingAs($other)->postJson('/api/v1/me/conversations', ['assistant_id' => $assistant->id])->assertStatus(422);
        $this->actingAs($member)->put("/assistenten/{$assistant->id}", self::assistantInput(['lock_version' => 1]))->assertForbidden();
    }

    public function test_private_entries_stay_private_for_the_administration(): void
    {
        $owner = $this->signIn();
        $this->post('/wissen', ['name' => 'Privat', 'protection_level' => 'internal', 'sharing_scope' => 'private'])->assertRedirect();
        $collection = KnowledgeCollection::query()->sole();
        $this->assertSame($owner->id, $collection->owner_id);
        $this->signInAdmin();
        $this->get("/wissen/{$collection->id}")->assertNotFound();
        $this->get('/wissen')->assertOk()->assertDontSee('Privat"', false);
    }

    public function test_shared_assistant_needs_shared_knowledge(): void
    {
        $user = $this->signIn('editor');
        $collection = KnowledgeCollection::query()->create(['owner_id' => $user->id, 'name' => 'Privat', 'protection_level' => 'internal', 'sharing_scope' => 'private']);
        $this->post('/assistenten', self::assistantInput(['sharing_scope' => 'organization', 'collection_ids' => [$collection->id]]))->assertSessionHasErrors('collection_ids');
        $this->post('/assistenten', self::assistantInput(['protection_level' => 'public', 'collection_ids' => [$collection->id]]))->assertSessionHasErrors('collection_ids');
    }

    public function test_upload_is_encrypted_indexed_and_deleted_with_the_collection(): void
    {
        $user = $this->signIn();
        $collection = KnowledgeCollection::query()->create(['owner_id' => $user->id, 'name' => 'Haus', 'protection_level' => 'internal', 'sharing_scope' => 'private']);
        $this->post("/wissen/{$collection->id}/dateien", ['files' => [UploadedFile::fake()->createWithContent('haus.md', "# Pausen\n\nDie grosse Pause dauert zwanzig Minuten.")]])->assertSessionHasNoErrors();
        $file = KnowledgeFile::query()->sole();
        $this->assertSame('indexed', $file->index_status);
        $this->assertStringNotContainsString('Pause', (string) Storage::disk('local')->get($file->storage_key).json_encode(DB::table('knowledge_chunks')->get()));
        $this->assertStringContainsString('zwanzig', $this->get("/wissen/{$collection->id}/dateien/{$file->id}")->assertOk()->getContent());
        $this->delete("/wissen/{$collection->id}")->assertRedirect('/wissen');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, DB::table('knowledge_chunks')->count());
    }

    public function test_export_and_import(): void
    {
        $user = $this->signIn();
        $this->post('/assistenten', self::assistantInput());
        $assistant = Assistant::query()->sole();
        $response = $this->get("/assistenten/{$assistant->id}/export")->assertOk();
        $json = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->getContent();
        $this->assertStringNotContainsString($user->email, $json);
        $this->post('/assistenten/import', ['file' => UploadedFile::fake()->createWithContent('a.json', $json)])->assertSessionHasNoErrors();
        $this->assertSame(2, Assistant::query()->where('owner_id', $user->id)->count());
    }
}
