<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Modelle pro Gruppe (#23), Zweck statt Modell mit «Auto» (#24), eigene Favoriten und Standardmodell (#25). Nur Ergänzungen. */
return new class extends Migration
{
    private const TABLES = ['models', 'model_groups', 'model_preferences', 'conversations', 'usage_events'];

    public function up(): void
    {
        // eigenes Feld statt «keine Gruppe = für alle»: Wird die letzte Gruppe gelöscht, bleibt das Modell gesperrt
        StrictSchema::addColumns('models', function (Blueprint $t) {
            $t->string('access_scope', 20)->default('organization');
        }, ['access_scope' => ['models_access_check', "access_scope in ('organization', 'groups')"]]);
        StrictSchema::addColumns('conversations', function (Blueprint $t) {
            $t->string('model_purpose', 20)->nullable();
        }, ['model_purpose' => ['conversations_model_purpose_check', "model_purpose in ('text', 'reasoning', 'code', 'fast') and (model_purpose is null or model_id is null)"]]);

        Schema::create('model_groups', function (Blueprint $t) {
            $t->id();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('model_id')->constrained('models')->cascadeOnDelete();
            $t->foreignUuid('user_group_id')->index()->constrained('user_groups')->cascadeOnDelete();
            $t->timestampTz('created_at');
            $t->uuid('created_by_id')->nullable();
            $t->unique(['model_id', 'user_group_id']);
        });
        Schema::create('model_preferences', function (Blueprint $t) {
            $t->id();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('model_id')->index()->constrained('models')->cascadeOnDelete();
            $t->integer('favorite_position')->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestampTz('created_at');
            $t->uuid('created_by_id')->nullable();
            $t->unique(['user_id', 'model_id']);
        });
        StrictSchema::harden('model_preferences', ['model_preferences_used_check' => 'favorite_position is not null or is_default']);
        DB::statement('create unique index model_preferences_one_default on model_preferences (user_id) where is_default');
        foreach (self::TABLES as $table) {
            StrictSchema::comment($table);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('model_preferences');
        Schema::dropIfExists('model_groups');
        DB::statement('alter table conversations drop constraint if exists conversations_model_purpose_check');
        Schema::table('conversations', fn (Blueprint $t) => $t->dropColumn('model_purpose'));
        DB::statement('alter table models drop constraint if exists models_access_check');
        Schema::table('models', fn (Blueprint $t) => $t->dropColumn('access_scope'));
    }
};
