<?php

namespace Tests\Feature;

use App\Access\AccountService;
use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Gateway\GatewayException;
use App\Jobs\TranscribeRecording;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Transcription;
use App\Models\User;
use App\Support\EncryptedFiles;
use App\Transcription\MeetingNotice;
use App\Transcription\Transcriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Transkription von Diktaten und Sitzungen (#18). Alle Inhalte sind erfunden. */
class TranscriptionTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = 'Traktandum eins: Der Ausflug ist am Donnerstag.';

    private function recording(string $name = 'Teamsitzung Mai.wav'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, 'RIFF'.pack('V', 36).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8).'data'.pack('V', 0).'TONSPUR');
    }

    /** Ort, den die Seite für die Stufe anzeigt */
    private function place(string $level): ?string
    {
        return app(Gateway::class)->transcription(User::query()->findOrFail(auth()->id()), ProtectionLevel::from($level))?->inference_endpoint_id;
    }

    /** @param array<string, mixed> $more */
    private function meeting(array $more = []): array
    {
        $level = ($more['concerns_individuals'] ?? '0') === '1' ? 'sensitive' : 'confidential';

        return $more + ['recording_kind' => 'meeting', 'endpoint_id' => $this->place($level), 'concerns_individuals' => '0', 'protection_level' => 'confidential', 'consent' => '1', 'notice_version' => MeetingNotice::VERSION, 'file' => $this->recording()];
    }

    /** @param array<string, mixed> $more */
    private function dictation(array $more = []): array
    {
        return $more + ['recording_kind' => 'dictation', 'endpoint_id' => $this->place($more['protection_level'] ?? 'internal'), 'protection_level' => 'internal', 'file' => $this->recording('Notiz.wav')];
    }

    /** @param array<string, mixed> $more */
    private function entry(User $user, array $more = []): Transcription
    {
        $entry = Transcription::query()->create(array_diff_key($more, ['created_at' => 1]) + [
            'user_id' => $user->id, 'title' => 'Sitzung', 'recording_kind' => 'dictation', 'protection_level' => 'internal', 'status' => 'done', 'mime_type' => 'audio/wav',
            'size_bytes' => 5, 'content' => self::TEXT, 'endpoint_label' => 'GPU-Server, Musterwil',
        ]);
        if (isset($more['created_at'])) {
            $entry->forceFill(['created_at' => $more['created_at']])->saveQuietly();
        }

        return $entry;
    }

    private function answer(): void
    {
        Http::fake(['*/audio/transcriptions' => Http::response(['text' => self::TEXT])]);
    }

    /** Eigener Server bis «besonders schützenswert», Anbieter bis «vertraulich», Letzterer mit dem ersten Modell nach Namen. */
    private function places(bool $internal = true): void
    {
        $this->model($this->endpoint('ch_api', 'confidential'), 'A-Whisper', ['speech'], 'transcription');
        if ($internal) {
            $this->model($this->endpoint(), 'Whisper', ['speech'], 'transcription');
        }
    }

    public function test_a_dictation_becomes_text_and_the_recording_disappears(): void
    {
        $this->places();
        $this->answer();
        $user = $this->signIn();
        $this->post('/transkription', $this->dictation())->assertSessionHasNoErrors();

        $entry = Transcription::query()->sole();
        $this->assertSame(['done', self::TEXT, null, 'Notiz', null], [$entry->status, $entry->content, $entry->storage_key, $entry->title, $entry->consent_confirmed_at]);
        $this->assertSame([], Storage::disk('local')->allFiles());
        // der eigene Server geht vor; der Name der Datei bleibt hier
        Http::assertSent(fn (Request $r): bool => str_starts_with($r->url(), self::LOCAL) && $r->isMultipart() && str_contains($r->body(), 'TONSPUR') && str_contains($r->body(), 'aufnahme.wav') && ! str_contains($r->body(), 'Notiz'));
        $row = DB::table('transcriptions')->sole();
        $this->assertStringNotContainsString('Traktandum', $row->content);
        $this->assertStringNotContainsString('Notiz', $row->title);
        $this->assertDatabaseHas('usage_events', ['outcome' => 'ok', 'protection_level' => 'internal']);
        $this->get("/transkription/{$entry->id}")->assertInertia(fn ($page) => $page->where('transcription.content', self::TEXT)->where('transcription.has_recording', false));
        $this->assertSame(self::TEXT, $this->get("/transkription/{$entry->id}/text")->assertOk()->getContent());
        $this->assertSame($user->id, $entry->user_id);
    }

    public function test_recording_is_encrypted_while_it_waits_and_the_job_holds_only_ids(): void
    {
        Queue::fake();
        $this->places();
        $this->signIn();
        $this->post('/transkription', $this->dictation())->assertSessionHasNoErrors();

        [$file] = Storage::disk('local')->allFiles();
        $this->assertStringNotContainsString('TONSPUR', (string) Storage::disk('local')->get($file));
        Queue::assertPushed(TranscribeRecording::class, fn (TranscribeRecording $job): bool => ! str_contains(serialize($job), 'Notiz'));
    }

    public function test_a_meeting_needs_consent_and_the_question_about_individuals(): void
    {
        Queue::fake();
        $this->places();
        $this->signIn();
        foreach (['consent' => '0', 'notice_version' => '0', 'concerns_individuals' => null, 'protection_level' => 'public'] as $field => $value) {
            $this->post('/transkription', $this->meeting([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post('/transkription', $this->meeting())->assertSessionHasNoErrors();
        $entry = Transcription::query()->sole();
        $this->assertNotNull($entry->consent_confirmed_at);
        $this->assertSame([MeetingNotice::VERSION, false, 'confidential'], [$entry->consent_text_version, $entry->concerns_individuals, $entry->protection_level->value]);
    }

    public function test_talks_about_individuals_stay_on_the_own_server_whatever_is_sent(): void
    {
        $this->places();
        $this->answer();
        $this->signIn();
        $this->post('/transkription', $this->meeting(['concerns_individuals' => '1', 'protection_level' => 'internal']))->assertSessionHasNoErrors();

        $this->assertSame('sensitive', Transcription::query()->sole()->protection_level->value);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => str_starts_with($r->url(), self::LOCAL));
    }

    public function test_without_an_own_server_talks_about_individuals_are_refused_and_team_meetings_go_to_the_provider(): void
    {
        $this->places(internal: false);
        $this->answer();
        $this->signIn();
        $this->post('/transkription', $this->meeting(['concerns_individuals' => '1']))->assertSessionHasErrors('protection_level');
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();

        $this->post('/transkription', $this->meeting())->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $r): bool => str_starts_with($r->url(), self::PROVIDER));
        $this->get('/transkription')->assertInertia(fn ($page) => $page->where('places.sensitive', null)
            ->where('places.confidential.notice', fn (string $text): bool => str_contains($text, 'Umwandlung in Text: Anbieter, Musterwil (externer Anbieter in der Schweiz)') && str_contains($text, 'nach 90 Tagen ohne Änderung') && str_contains($text, 'freiwillig')));
    }

    public function test_a_changed_place_needs_a_new_consent(): void
    {
        Queue::fake();
        $this->places();
        $this->signIn();
        $this->post('/transkription', $this->meeting(['endpoint_id' => (string) Str::uuid7()]))->assertSessionHasErrors('endpoint_id');
        $this->post('/transkription', $this->meeting())->assertSessionHasNoErrors();
        $entry = Transcription::query()->sole();
        DB::table('inference_endpoints')->where('endpoint_kind', 'internal')->update(['is_active' => false]);

        $this->app->forgetScopedInstances();
        $this->app->call([new TranscribeRecording($entry->organization_id, $entry->id), 'handle']);
        $entry->refresh();
        $this->assertSame('failed', $entry->status);
        $this->assertStringContainsString('Betriebsort', (string) $entry->failure_message);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();
    }

    public function test_right_role_and_format_are_checked(): void
    {
        $this->places();
        $this->signIn('learner');
        $this->post('/transkription', $this->dictation())->assertForbidden();
        $user = $this->signIn();
        foreach ([UploadedFile::fake()->createWithContent('a.wav', '<?php echo 1;'), $this->recording('film.mp4'), $this->recording('a.mp3')] as $file) {
            $this->post('/transkription', $this->dictation(['file' => $file]))->assertSessionHasErrors('file');
        }
        $user->role->permissions()->where('permission', 'confidential_data.process')->delete();
        $this->actingAs(User::query()->findOrFail($user->id));
        $this->post('/transkription', $this->dictation(['protection_level' => 'confidential']))->assertSessionHasErrors('protection_level');
        $this->assertSame(0, Transcription::query()->count());
    }

    public function test_failure_deletes_the_recording_and_says_why(): void
    {
        $this->places();
        Http::fake(['*' => Http::response(['error' => 'geheimer Inhalt'], 500)]);
        $this->signIn();
        try {
            $this->withoutExceptionHandling()->post('/transkription', $this->dictation());
            $this->fail('Der Auftrag hätte scheitern müssen.');
        } catch (GatewayException) {
        }
        $entry = Transcription::query()->sole();
        $this->assertSame(['failed', null], [$entry->status, $entry->storage_key]);
        $this->assertStringNotContainsString('geheim', (string) $entry->failure_message);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_everything_belongs_only_to_the_person(): void
    {
        $entry = $this->entry(User::factory()->create(), ['title' => 'Fremde Sitzung']);
        $this->signIn('admin');
        $this->get("/transkription/{$entry->id}")->assertNotFound();
        $this->get("/transkription/{$entry->id}/text")->assertNotFound();
        $this->post("/transkription/{$entry->id}/unterhaltung")->assertNotFound();
        $this->delete("/transkription/{$entry->id}")->assertNotFound();
        $this->get('/transkription')->assertInertia(fn ($page) => $page->has('transcriptions', 0));
    }

    public function test_the_chat_knows_the_text_without_a_copy_and_keeps_the_level(): void
    {
        $this->model($this->endpoint());
        Http::fake(['*' => self::sse('Beschluss: Donnerstag.')]);
        $entry = $this->entry($this->signIn(), ['protection_level' => 'confidential']);
        $this->post("/transkription/{$entry->id}/unterhaltung")->assertRedirect();
        $conversation = Conversation::query()->sole();
        $this->assertSame('confidential', $conversation->protection_level->value);

        $path = "/api/v1/me/conversations/{$conversation->id}";
        $etag = (string) $this->getJson($path)->assertJsonPath('data.is_pinnable', false)->assertJsonPath('data.transcription.has_text', true)->headers->get('ETag');
        $this->patchJson($path, ['is_pinned' => true], ['If-Match' => $etag])->assertUnprocessable()->assertJsonPath('code', fn (string $c): bool => str_ends_with($c, 'transcription_not_pinnable'));
        $this->patchJson($path, ['protection_level' => 'internal'], ['If-Match' => $etag])->assertUnprocessable();

        $this->ask($conversation, 'Was wurde beschlossen?');
        Http::assertSent(fn (Request $r): bool => str_contains((string) json_encode($r->data(), JSON_UNESCAPED_UNICODE), self::TEXT) && ! isset($r->data()['tools']));
        $this->assertFalse(Message::query()->get()->contains(fn (Message $m): bool => str_contains($m->content, self::TEXT)));
    }

    public function test_personal_data_in_the_text_is_reported_with_the_first_question(): void
    {
        $this->model($this->endpoint());
        Http::fake(['*' => self::sse('Gut.')]);
        $entry = $this->entry($this->signIn(), ['content' => 'Bitte melden bei nina.muster@schule.example.']);
        $this->post("/transkription/{$entry->id}/unterhaltung");
        $conversation = Conversation::query()->sole();
        $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => 'Fasse zusammen'])->assertConflict();
        Http::assertNothingSent();
        $this->ask($conversation, 'Fasse zusammen', ['personal_data_confirmed' => true]);
        $this->ask($conversation, 'Und kürzer');
    }

    public function test_withdrawal_deletes_recording_text_and_conversations(): void
    {
        $user = $this->signIn();
        $entry = $this->entry($user, ['storage_key' => EncryptedFiles::store('recordings', 'Ton')]);
        $conversation = $this->conversation($user, ['transcription_id' => $entry->id]);
        $message = Message::query()->create(['conversation_id' => $conversation->id, 'position' => 1, 'author_role' => 'user', 'content' => 'Frage', 'created_at' => now()]);
        MessageAttachment::query()->create(['user_id' => $user->id, 'message_id' => $message->id, 'file_name' => 'a.txt', 'mime_type' => 'text/plain', 'size_bytes' => 1, 'storage_key' => EncryptedFiles::store('attachments', 'x'), 'created_at' => now()]);
        $other = $this->conversation($user);
        // auch wer das Recht nicht mehr hat, kann einen Widerruf umsetzen
        $user->role->permissions()->where('permission', 'transcriptions.write')->delete();
        $this->actingAs(User::query()->findOrFail($user->id));

        $this->delete("/transkription/{$entry->id}")->assertRedirect('/transkription');
        $this->assertSame([$other->id], Conversation::query()->pluck('id')->all());
        $this->assertSame([0, 0], [Transcription::query()->count(), Message::query()->count()]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_job_after_the_withdrawal_leaves_nothing_behind(): void
    {
        $this->places();
        Http::fake(function () {
            Transcription::query()->sole()->delete();

            return Http::response(['text' => self::TEXT]);
        });
        $this->signIn();
        $this->post('/transkription', $this->dictation());
        $this->assertSame(0, Transcription::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_deadlines(): void
    {
        $user = $this->signIn();
        AiSetting::current()->update(['retention_days' => 365]);
        $old = $this->entry($user, ['created_at' => now()->subDays(31)]);
        $used = $this->entry($user, ['created_at' => now()->subDays(31)]);
        $conversation = $this->conversation($user, ['transcription_id' => $used->id]);
        $fresh = $this->entry($user, ['created_at' => now()->subDays(29)]);

        $this->artisan('ai:loeschfristen --vorschau')->expectsOutputToContain('Transkriptionen: 2')->assertSuccessful();
        $this->assertSame(3, Transcription::query()->count());
        $this->artisan('ai:loeschfristen')->assertSuccessful();
        $this->assertNull(Transcription::query()->find($old->id));
        $this->assertSame(['expired', null], [$used->refresh()->status, $used->content]);
        $this->assertSame(self::TEXT, $fresh->refresh()->content);
        $conversation->delete();
        $this->artisan('ai:loeschfristen')->assertSuccessful();
        $this->assertNull(Transcription::query()->find($used->id));
    }

    public function test_hanging_recordings_go_within_a_day_but_restricted_accounts_stay_untouched(): void
    {
        $user = $this->signIn();
        $values = ['status' => 'running', 'content' => null, 'created_at' => now()->subHours(23)];
        $stuck = $this->entry($user, ['storage_key' => EncryptedFiles::store('recordings', 'Ton')] + $values);
        $young = $this->entry($user, ['storage_key' => EncryptedFiles::store('recordings', 'Ton'), 'created_at' => now()->subHours(21)] + $values);
        $kept = $this->entry($locked = User::factory()->create(), ['storage_key' => EncryptedFiles::store('recordings', 'Ton')] + $values);

        $orphan = EncryptedFiles::store('recordings', 'Ton');
        touch(Storage::disk('local')->path($orphan), now()->subDay()->getTimestamp());
        Transcriber::sweepRecordings([$locked->id]);
        $this->assertSame(['failed', null], [$stuck->refresh()->status, $stuck->storage_key]);
        $this->assertNotNull($young->refresh()->storage_key);
        $this->assertNotNull($kept->refresh()->storage_key);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_account_deletion_takes_recordings_along(): void
    {
        $user = User::factory()->create();
        $this->entry($user, ['storage_key' => EncryptedFiles::store('recordings', 'Ton')]);
        AccountService::delete($user, $this->signInAdmin());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_usage_limit_stops_uploads(): void
    {
        $this->places();
        $this->answer();
        AiSetting::current()->update(['usage_limit_tokens' => 10]);
        $this->signIn();
        $this->post('/transkription', $this->dictation())->assertSessionHasNoErrors();
        $this->post('/transkription', $this->dictation())->assertSessionHasErrors('file');
    }
}
