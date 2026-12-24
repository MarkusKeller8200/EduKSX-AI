<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Transkription von Diktaten und Sitzungen (#18) mit eigenem Recht. Nur Ergänzungen. */
return new class extends Migration
{
    private const NOTE_OLD = 'Audio in Text umwandeln. Die Funktion ist noch nicht umgesetzt.';

    private const NOTE_NEW = 'Wandelt Aufnahmen in Text um, Seite «Transkription».';

    public function up(): void
    {
        Schema::create('transcriptions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->text('title');
            $t->string('recording_kind', 20);
            $t->boolean('concerns_individuals')->nullable();
            $t->string('protection_level', 20);
            $t->string('status', 20);
            $t->string('failure_message', 300)->nullable();
            $t->string('mime_type', 100);
            $t->integer('size_bytes');
            $t->string('storage_key', 200)->nullable();
            $t->text('content')->nullable();
            $t->foreignUuid('model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->string('model_label', 150)->nullable();
            $t->foreignUuid('inference_endpoint_id')->nullable()->index()->constrained('inference_endpoints')->nullOnDelete();
            $t->string('endpoint_label', 400);
            $t->timestampTz('consent_confirmed_at')->nullable();
            $t->string('consent_text_version', 20)->nullable();
            $t->timestampTz('completed_at')->nullable();
            $t->timestampTz('created_at');
            $t->uuid('created_by_id')->nullable();
            $t->timestampTz('updated_at');
            $t->uuid('updated_by_id')->nullable();
            $t->integer('lock_version')->default(1);
            $t->index(['user_id', 'created_at']);
            $t->index('created_at');
        });
        StrictSchema::harden('transcriptions', [
            'transcriptions_kind_check' => "recording_kind in ('dictation', 'meeting')",
            'transcriptions_level_check' => "protection_level in ('public', 'internal', 'confidential', 'sensitive')",
            'transcriptions_status_check' => "status in ('pending', 'running', 'done', 'failed', 'expired')",
            // Sitzung nur mit bestätigter Einwilligung; Gespräche über einzelne Personen nur auf dem eigenen Server
            'transcriptions_consent_check' => "recording_kind = 'dictation' or (consent_confirmed_at is not null and consent_text_version is not null and concerns_individuals is not null)",
            'transcriptions_individuals_check' => "concerns_individuals is not true or protection_level = 'sensitive'",
        ]);
        Schema::table('conversations', fn (Blueprint $t) => $t->foreignUuid('transcription_id')->nullable()->index()->constrained('transcriptions')->cascadeOnDelete());
        DB::statement('alter table conversations add constraint conversations_transcription_pin_check check (transcription_id is null or not is_pinned)');
        StrictSchema::comment('transcriptions');
        StrictSchema::comment('conversations');

        // Neue Instanzen erhalten das Recht mit den Grunddaten (App\Setup\BaseData), bestehende hier
        $roles = DB::table('roles')->whereIn('role_key', ['staff', 'editor', 'privacy', 'president'])->get(['id', 'organization_id']);
        foreach ($roles as $role) {
            DB::table('role_permissions')->insert(['id' => (string) Str::uuid7(), 'organization_id' => $role->organization_id, 'role_id' => $role->id, 'permission' => 'transcriptions.write']);
        }
        DB::table('models')->where('description', self::NOTE_OLD)->update(['description' => self::NOTE_NEW]);
    }

    public function down(): void
    {
        DB::table('models')->where('description', self::NOTE_NEW)->update(['description' => self::NOTE_OLD]);
        DB::table('role_permissions')->where('permission', 'transcriptions.write')->delete();
        DB::statement('alter table conversations drop constraint if exists conversations_transcription_pin_check');
        Schema::table('conversations', fn (Blueprint $t) => $t->dropConstrainedForeignId('transcription_id'));
        Schema::dropIfExists('transcriptions');
    }
};
