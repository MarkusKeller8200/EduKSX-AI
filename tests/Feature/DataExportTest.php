<?php

namespace Tests\Feature;

use App\Models\KnowledgeCollection;
use App\Models\KnowledgeFile;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Transcription;
use App\Models\User;
use App\Support\EncryptedFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** «Meine Daten» (#16): nur eigene Unterhaltungen und Angaben. Alle Inhalte sind erfunden. */
class DataExportTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> Name => Inhalt */
    private function download(): array
    {
        $response = $this->get('/konto/daten/export')->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $path = (string) tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $response->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CHECKCONS));
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[(string) $zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
        }
        unlink($path);

        return $files;
    }

    private function fill(User $user, string $mark): void
    {
        $conversation = $this->conversation($user, ['title' => "Brief {$mark}"]);
        $message = Message::query()->create(['conversation_id' => $conversation->id, 'position' => 1, 'author_role' => 'user', 'content' => "Frage {$mark}", 'created_at' => now()]);
        MessageAttachment::query()->create(['user_id' => $user->id, 'message_id' => $message->id, 'file_name' => "../../Anhang {$mark}.txt", 'mime_type' => 'text/plain', 'size_bytes' => 5, 'storage_key' => EncryptedFiles::store('attachments', "Datei {$mark}"), 'created_at' => now()]);
        Transcription::query()->create(['user_id' => $user->id, 'title' => "Sitzung {$mark}", 'recording_kind' => 'dictation', 'protection_level' => 'internal', 'status' => 'pending', 'mime_type' => 'audio/wav', 'size_bytes' => 5, 'content' => "Protokoll {$mark}", 'storage_key' => EncryptedFiles::store('recordings', "Tonspur {$mark}"), 'endpoint_label' => 'Server']);
        $collection = KnowledgeCollection::query()->create(['owner_id' => $user->id, 'name' => "Sammlung {$mark}", 'protection_level' => 'internal', 'sharing_scope' => 'organization']);
        KnowledgeFile::query()->create(['knowledge_collection_id' => $collection->id, 'file_name' => "Wissen {$mark}.md", 'mime_type' => 'text/markdown', 'size_bytes' => 5, 'storage_key' => EncryptedFiles::store('knowledge', "Wissen {$mark}"), 'content_hash' => $mark, 'index_status' => 'pending']);
    }

    public function test_export_holds_everything_of_the_person_and_nothing_of_others(): void
    {
        $other = User::factory()->withTwoFactor()->create(['name' => 'Fremde Person']);
        $this->fill($other, 'FREMD');
        $user = User::factory()->create(['name' => 'Nina Muster', 'two_factor_secret' => 'GEHEIMNISWERT']);
        $this->fill($user, 'EIGEN');
        $this->actingAs($user);
        $files = $this->download();

        $all = implode("\n", array_keys($files))."\n".implode("\n", $files);
        $this->assertStringNotContainsString('FREMD', $all);
        $this->assertStringNotContainsString('Fremde Person', $all);
        foreach (['Frage EIGEN', 'Protokoll EIGEN', 'Tonspur EIGEN', 'Datei EIGEN', 'Wissen EIGEN', 'Sammlung EIGEN', 'Nina Muster'] as $text) {
            $this->assertStringContainsString($text, $all);
        }
        foreach ([(string) $user->password, (string) $user->two_factor_secret] as $secret) {
            $this->assertStringNotContainsString($secret, $all);
        }
        foreach (array_keys($files) as $name) {
            $this->assertStringNotContainsString('..', $name);
        }
        $this->assertSame('Nina Muster', json_decode($files['angaben.json'], true)['konto']['name']);
        $this->assertDatabaseHas('security_events', ['action' => 'account.data_exported']);
        $this->assertSame([], glob(sys_get_temp_dir().'/eduksx-ai-export/*'));
    }

    public function test_a_missing_file_does_not_stop_the_export(): void
    {
        $user = $this->signIn();
        $this->fill($user, 'EIGEN');
        Storage::disk('local')->delete(MessageAttachment::query()->sole()->storage_key);
        $files = $this->download();
        $this->assertNotEmpty(array_filter(array_keys($files), fn (string $n): bool => str_ends_with($n, '.fehlt.txt')));
        $this->assertStringContainsString('Wissen EIGEN', implode($files));
    }

    public function test_a_second_factor_must_be_fresh(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->withSession(['login.second_factor' => $user->id])->get('/konto/daten/export')->assertRedirect('/konto/daten')->assertSessionHas('error');
        $this->assertDatabaseMissing('security_events', ['action' => 'account.data_exported']);
    }

    public function test_guests_get_nothing(): void
    {
        $this->get('/konto/daten/export')->assertRedirect('/anmelden');
    }
}
