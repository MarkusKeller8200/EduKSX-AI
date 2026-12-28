<?php

namespace Tests\Feature;

use App\Jobs\IndexKnowledgeFile;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\InferenceEndpoint;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Models\LanguageModel;
use App\Models\User;
use App\Support\EncryptedFiles;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        $this->assertSame(0, DB::table(SecurityLog::table())->where('action', 'knowledge.sent_to_provider')->count());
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

    /** Sammlung mit einer Datei, die über der Stufe liegt, und einer ohne Personendaten */
    private function mixed(User $user, InferenceEndpoint $provider): Conversation
    {
        $collection = $this->collection($user);
        $this->upload($collection, $provider)->assertSessionHasNoErrors();
        $this->post("/wissen/{$collection->id}/dateien", ['endpoint_id' => $provider->id, 'files' => [UploadedFile::fake()->createWithContent('absenzen.md', 'Hans Muster, geboren am 3.4.2015, fehlt in der grossen Pause.')]])->assertSessionHasNoErrors();
        $this->forget();

        return $this->question($user, $collection);
    }

    private function sentToChat(string $text): bool
    {
        return Http::recorded(fn (Request $r): bool => str_ends_with($r->url(), '/chat/completions') && str_contains((string) json_encode($r->data(), JSON_UNESCAPED_UNICODE), $text))->isNotEmpty();
    }

    public function test_found_personal_data_needs_a_decision_before_it_reaches_a_provider(): void
    {
        $provider = $this->provider();
        $this->model($provider);
        $conversation = $this->mixed($this->signIn(), $provider);
        $url = "/api/v1/me/conversations/{$conversation->id}/messages";

        $this->postJson($url, ['content' => 'Wer fehlt in der Pause?'])->assertStatus(409)->assertJsonPath('code', 'personal_data_in_sources')
            ->assertJsonPath('errors.files', ['absenzen.md, Abschnitt 1'])->assertJsonPath('errors.texts.0', 'Hans Muster, geboren am 3.4.2015, fehlt in der grossen Pause.')->assertJsonPath('errors.findings', ['Geburtsdatum'])->assertJsonPath('errors.recommended_level.0', 'confidential');
        $this->assertSame(0, $conversation->messages()->count());
        $this->assertFalse($this->sentToChat(''));
        $this->postJson($url, ['content' => 'Pause?', 'flagged_sources' => 'ja'])->assertStatus(422);

        $this->ask($conversation, 'Wer fehlt in der Pause?', ['flagged_sources' => 'omit']);
        $this->assertTrue($this->sentToChat('zwanzig'));
        $this->assertFalse($this->sentToChat('Muster'));

        // auch «Neu erzeugen» fragt nach und behält bis zum Entscheid die alte Antwort
        $again = "/api/v1/me/conversations/{$conversation->id}/regenerate";
        $this->postJson($again)->assertStatus(409)->assertJsonPath('code', 'personal_data_in_sources');
        $this->assertSame(2, $conversation->messages()->count());
        $this->assertFalse($this->sentToChat('Muster'));
        $this->postJson($again, ['flagged_sources' => 'send'])->assertOk()->streamedContent();
        $this->assertTrue($this->sentToChat('Muster'));
    }

    public function test_no_decision_on_the_own_server_or_at_the_matching_level(): void
    {
        $provider = $this->provider();
        $this->model($provider);
        $user = $this->signIn('admin');
        $conversation = $this->mixed($user, $provider);
        $conversation->forceFill(['protection_level' => 'confidential'])->save();
        $this->ask($conversation, 'Wer fehlt in der Pause?');
        $this->assertTrue($this->sentToChat('Muster'));

        LanguageModel::query()->where('purpose', 'chat')->update(['is_enabled' => false]);
        $this->model($this->endpoint(), 'Eigenes');
        $this->forget();
        $this->ask($this->question($user, KnowledgeCollection::query()->sole()), 'Wer fehlt in der Pause?');
        $this->assertCount(1, Http::recorded(fn (Request $r): bool => $r->url() === self::LOCAL.'/chat/completions'));
    }

    public function test_a_question_with_personal_data_is_confirmed_before_any_search(): void
    {
        $provider = $this->provider();
        $this->model($provider);
        $conversation = $this->mixed($this->signIn(), $provider);
        $before = count($this->embedded());
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => 'Pause von Tim, geboren am 3.4.2015?'])->assertStatus(409)->assertJsonPath('code', 'personal_data_suspected');
        $this->assertCount($before, $this->embedded());
    }

    /** Unterhaltung mit einer Runde auf dem eigenen Server; danach antwortet der Anbieter. */
    private function moved(InferenceEndpoint $provider): Conversation
    {
        $own = $this->model($this->endpoint(), 'Eigenes');
        $conversation = $this->conversation($this->signIn());
        $this->ask($conversation, 'Tim, geboren am 3.4.2015, fehlt oft.', ['personal_data_confirmed' => true]);
        $own->forceFill(['is_enabled' => false])->save();
        $this->model($provider);
        $this->forget();

        return $conversation;
    }

    private function sentToProvider(string $text): bool
    {
        return Http::recorded(fn (Request $r): bool => $r->url() === self::PROVIDER.'/chat/completions' && str_contains((string) json_encode($r->data(), JSON_UNESCAPED_UNICODE), $text))->isNotEmpty();
    }

    public function test_the_history_needs_a_decision_before_a_new_provider_gets_it(): void
    {
        $conversation = $this->moved($this->provider());
        $url = "/api/v1/me/conversations/{$conversation->id}/messages";

        $response = $this->postJson($url, ['content' => 'Und jetzt?'])->assertStatus(409)->assertJsonPath('code', 'personal_data_in_history')
            ->assertJsonPath('errors.findings', ['Geburtsdatum'])->assertJsonPath('errors.texts', ['Tim, geboren am 3.4.2015, fehlt oft.']);
        $this->assertStringStartsWith('Frage vom ', $response->json('errors.files.0'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(2, $conversation->messages()->count());
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/regenerate")->assertStatus(409)->assertJsonPath('code', 'personal_data_in_history');
        $this->assertFalse($this->sentToProvider(''));

        // eine Zustimmung für einen anderen Betriebsort zählt nicht
        $own = InferenceEndpoint::query()->where('endpoint_kind', 'internal')->firstOrFail();
        $this->postJson($url, ['content' => 'Und jetzt?', 'history_confirmed_for' => $own->id])->assertStatus(409);

        // nach dem Entscheid kennt der Anbieter den Verlauf, die nächste Frage geht ohne Rückfrage
        $this->ask($conversation, 'Und jetzt?', ['history_confirmed_for' => $response->json('errors.endpoint_id.0')]);
        $this->assertTrue($this->sentToProvider('Tim'));
        $this->ask($conversation, 'Und danach?');
        $this->assertSame(6, $conversation->messages()->count());
    }

    public function test_the_history_is_not_checked_when_the_check_is_switched_off(): void
    {
        $conversation = $this->moved($this->provider());
        AiSetting::current()->fill(['personal_data_check' => false])->save();
        $this->ask($conversation, 'Und jetzt?');
        $this->assertTrue($this->sentToProvider('Tim'));
        $this->assertSame(4, $conversation->messages()->count());
    }

    public function test_the_security_log_shows_which_file_went_to_which_provider(): void
    {
        $provider = $this->provider();
        $collection = $this->collection($this->signIn());
        $this->upload($collection, $provider)->assertSessionHasNoErrors();
        $row = DB::table(SecurityLog::table())->where('action', 'knowledge.sent_to_provider')->sole();
        $this->assertSame($collection->files()->sole()->id, $row->target_id);
        $details = (array) json_decode($row->details, true);
        $this->assertSame($provider->id, $details['endpoint_id']);
        $this->assertStringNotContainsString('.md', (string) json_encode($row));
    }
}
