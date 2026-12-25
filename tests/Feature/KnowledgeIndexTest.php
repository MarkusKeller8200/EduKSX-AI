<?php

namespace Tests\Feature;

use App\Jobs\IndexKnowledgeFile;
use App\Models\Conversation;
use App\Models\InferenceEndpoint;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Models\User;
use App\Support\EncryptedFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Suchindex beim eigenen Server oder beim Schweizer Anbieter (#35). Alle Inhalte sind erfunden. */
class KnowledgeIndexTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = "# Pausen\n\nDie grosse Pause dauert zwanzig Minuten.";

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake([
            '*/embeddings' => fn (Request $r) => Http::response(['data' => array_map(fn (): array => ['embedding' => [1.0, 0.0]], $r['input'])]),
            '*/chat/completions' => self::sse('Antwort'),
        ]);
    }

    private function provider(string $level = 'confidential'): InferenceEndpoint
    {
        $endpoint = $this->endpoint('ch_api', $level);
        $this->model($endpoint, 'A-Index', ['embedding'], 'embedding');

        return $endpoint;
    }

    private function collection(User $user, string $level = 'internal'): KnowledgeCollection
    {
        return KnowledgeCollection::query()->create(['owner_id' => $user->id, 'name' => 'Haus', 'protection_level' => $level, 'sharing_scope' => 'private']);
    }

    private function upload(KnowledgeCollection $collection, ?InferenceEndpoint $shown, string $text = self::TEXT): TestResponse
    {
        return $this->post("/wissen/{$collection->id}/dateien", ['endpoint_id' => $shown?->id, 'files' => [UploadedFile::fake()->createWithContent('haus.md', $text)]]);
    }

    private function question(User $user, KnowledgeCollection $collection, string $level = 'internal'): Conversation
    {
        $conversation = $this->conversation($user, ['protection_level' => $level]);
        $conversation->collections()->attach($collection->id, ['organization_id' => $collection->organization_id]);

        return $conversation;
    }

    /** @return list<string> Adressen der Anfragen an einen Suchindex */
    private function embedded(): array
    {
        return Http::recorded(fn (Request $r): bool => str_ends_with($r->url(), '/embeddings'))->map(fn (array $pair): string => $pair[0]->url())->values()->all();
    }

    private function forget(): void
    {
        $this->app->forgetScopedInstances();
    }

    public function test_an_approved_provider_builds_the_index_and_finds_by_meaning(): void
    {
        $provider = $this->provider();
        $this->model($provider);
        $user = $this->signIn();
        $collection = $this->collection($user);
        $this->get("/wissen/{$collection->id}")->assertInertia(fn ($page) => $page->where('indexPlace.id', $provider->id)->where('indexPlace.internal', false));
        $this->upload($collection, $provider)->assertSessionHasNoErrors();

        $this->assertSame([self::PROVIDER.'/embeddings'], $this->embedded());
        $this->assertNotNull(KnowledgeChunk::query()->sole()->embedding);
        // kein gemeinsames Wort: Der Treffer kommt nur über die Vektoren
        $this->assertStringContainsString('haus.md', $this->ask($this->question($user, $collection), 'Erholung?'));
        $this->assertCount(2, $this->embedded());
    }

    public function test_the_own_server_goes_first(): void
    {
        $this->provider();
        $this->model($this->endpoint(), 'Z-Index', ['embedding'], 'embedding');
        $collection = $this->collection($this->signIn());
        $this->upload($collection, null)->assertSessionHasNoErrors();
        $this->assertSame([self::LOCAL.'/embeddings'], $this->embedded());
    }

    public function test_sensitive_collections_and_questions_never_reach_a_provider(): void
    {
        $provider = $this->provider();
        $this->model($this->endpoint());
        $user = $this->signIn('admin');
        $sensitive = $this->collection($user, 'sensitive');
        $this->get("/wissen/{$sensitive->id}")->assertInertia(fn ($page) => $page->where('indexPlace', null));
        $this->upload($sensitive, $provider)->assertSessionHasNoErrors();
        $this->assertSame([], $this->embedded());
        $this->assertSame('indexed', KnowledgeFile::query()->sole()->index_status);

        // auch direkt mit dem Auftrag nicht
        $this->forget();
        IndexKnowledgeFile::dispatchSync($sensitive->organization_id, KnowledgeFile::query()->sole()->id, $provider->id);
        $this->assertSame([], $this->embedded());
    }

    public function test_a_provider_above_its_approved_level_gets_nothing(): void
    {
        $provider = $this->provider('internal');
        $collection = $this->collection($this->signIn('admin'), 'confidential');
        $this->upload($collection, $provider)->assertSessionHasNoErrors();
        $this->assertSame([], $this->embedded());
    }

    public function test_only_the_shown_provider_gets_the_files(): void
    {
        $this->provider();
        $collection = $this->collection($this->signIn());
        $this->upload($collection, null)->assertSessionHasErrors('endpoint_id');
        $this->assertSame(0, KnowledgeFile::query()->count());
        $this->post("/wissen/{$collection->id}/indexieren")->assertSessionHasErrors('endpoint_id');

        $file = KnowledgeFile::query()->create(['knowledge_collection_id' => $collection->id, 'file_name' => 'haus.md', 'mime_type' => 'text/markdown', 'size_bytes' => 5,
            'storage_key' => EncryptedFiles::store('knowledge', self::TEXT), 'content_hash' => str_repeat('a', 64), 'index_status' => 'pending']);
        IndexKnowledgeFile::dispatchSync($collection->organization_id, $file->id);
        $this->assertSame([], $this->embedded());
        $this->assertSame('indexed', $file->refresh()->index_status);
    }

    public function test_sections_with_personal_data_above_the_level_stay_here(): void
    {
        $provider = $this->provider();
        $collection = $this->collection($this->signIn());
        $this->upload($collection, $provider, self::TEXT."\n\n# Kontakt\n\nHans Muster, geboren am 3.4.2015, ist am Montag abwesend.")->assertSessionHasNoErrors();

        Http::assertNotSent(fn (Request $r): bool => str_contains($r->body(), 'Muster'));
        $chunks = KnowledgeChunk::query()->orderBy('position')->get();
        $this->assertTrue($chunks->contains(fn (KnowledgeChunk $c): bool => str_contains($c->content, 'Muster') && $c->embedding === null));
    }

    public function test_the_question_goes_only_where_the_answer_is_written(): void
    {
        $provider = $this->provider();
        $user = $this->signIn();
        $collection = $this->collection($user);
        $this->upload($collection, $provider)->assertSessionHasNoErrors();
        $this->assertCount(1, $this->embedded());

        // die Antwort schreibt der eigene Server: Die Frage geht nicht zusätzlich an den Anbieter, Wörter genügen
        $this->model($this->endpoint());
        $this->forget();
        $this->assertStringContainsString('haus.md', $this->ask($this->question($user, $collection), 'Wie lange dauert die grosse Pause?'));
        $this->assertCount(1, $this->embedded());
    }
}
