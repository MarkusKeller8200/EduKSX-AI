<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Nutzungslimit pro Person und Gruppe (#26), Rolle «Datenschutz» für eingeschränkte Konten (#16). Nur Ergänzungen. */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::addColumns('ai_settings', function (Blueprint $t) {
            $t->bigInteger('usage_limit_tokens')->nullable();
            $t->integer('usage_window_hours')->default(3);
        }, [
            'usage_limit_tokens' => ['ai_settings_usage_limit_check', 'usage_limit_tokens > 0'],
            'usage_window_hours' => ['ai_settings_usage_window_check', 'usage_window_hours between 1 and 24'],
        ]);
        StrictSchema::addColumns('user_groups', function (Blueprint $t) {
            $t->bigInteger('usage_limit_tokens')->nullable();
        }, ['usage_limit_tokens' => ['user_groups_usage_limit_check', 'usage_limit_tokens > 0']]);

        Schema::create('usage_counters', function (Blueprint $t) {
            $t->id();
            $t->uuid('organization_id')->index();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestampTz('period_started_at')->index();
            $t->bigInteger('tokens');
            $t->unique(['user_id', 'period_started_at']);
        });
        StrictSchema::harden('usage_counters', ['usage_counters_tokens_check' => 'tokens >= 0']);
        foreach (['ai_settings', 'user_groups', 'usage_counters'] as $table) {
            StrictSchema::comment($table);
        }

        // Neue Instanzen erhalten die Rolle mit den Grunddaten (App\Setup\BaseData), bestehende hier
        $rights = ['conversations.write', 'attachments.write', 'web_search.use', 'models.choose', 'assistants.write', 'knowledge.write', 'confidential_data.process', 'accounts.restrict_processing'];
        foreach (DB::table('roles')->distinct()->pluck('organization_id') as $organization) {
            if (DB::table('roles')->where('organization_id', $organization)->where('role_key', 'privacy')->exists()) {
                continue;
            }
            $id = (string) Str::uuid7();
            DB::table('roles')->insert([
                'id' => $id, 'organization_id' => $organization, 'role_key' => 'privacy', 'name' => 'Datenschutz',
                'description' => 'Schränkt die Bearbeitung einzelner Konten ein. Das Aufheben braucht zwei Personen mit dieser Rolle.',
                'is_fixed' => false, 'is_assignable' => true, 'lock_version' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('role_permissions')->insert(array_map(fn (string $right): array => [
                'id' => (string) Str::uuid7(), 'organization_id' => $organization, 'role_id' => $id, 'permission' => $right,
            ], $rights));
        }
    }

    public function down(): void
    {
        // Die Rolle bleibt, wenn Konten sie haben: Ein Konto ohne Rolle gibt es nicht
        $roles = DB::table('roles')->where('role_key', 'privacy')->whereNotIn('id', DB::table('users')->select('role_id'))->pluck('id');
        DB::table('role_permissions')->where('permission', 'accounts.restrict_processing')->orWhereIn('role_id', $roles)->delete();
        DB::table('roles')->whereIn('id', $roles)->delete();
        Schema::dropIfExists('usage_counters');
        DB::statement('alter table user_groups drop constraint if exists user_groups_usage_limit_check');
        Schema::table('user_groups', fn (Blueprint $t) => $t->dropColumn('usage_limit_tokens'));
        DB::statement('alter table ai_settings drop constraint if exists ai_settings_usage_limit_check');
        DB::statement('alter table ai_settings drop constraint if exists ai_settings_usage_window_check');
        Schema::table('ai_settings', fn (Blueprint $t) => $t->dropColumn(['usage_limit_tokens', 'usage_window_hours']));
    }
};
