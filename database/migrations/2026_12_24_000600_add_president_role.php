<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Rolle «Schulpräsidium» für bestehende Instanzen (#29); neue erhalten sie mit den Grunddaten (App\Setup\BaseData). */
return new class extends Migration
{
    public function up(): void
    {
        $rights = ['conversations.write', 'attachments.write', 'web_search.use', 'models.choose', 'assistants.write', 'knowledge.write', 'confidential_data.process', 'accounts.confirm_lift'];
        foreach (DB::table('roles')->distinct()->pluck('organization_id') as $organization) {
            if (DB::table('roles')->where('organization_id', $organization)->where('role_key', 'president')->exists()) {
                continue;
            }
            $id = (string) Str::uuid7();
            DB::table('roles')->insert([
                'id' => $id, 'organization_id' => $organization, 'role_key' => 'president', 'name' => 'Schulpräsidium',
                'description' => 'Bestätigt das Aufheben einer Einschränkung, wenn eine zweite Person mit der Rolle «Datenschutz» fehlt.',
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
        $roles = DB::table('roles')->where('role_key', 'president')->whereNotIn('id', DB::table('users')->select('role_id'))->pluck('id');
        DB::table('role_permissions')->where('permission', 'accounts.confirm_lift')->orWhereIn('role_id', $roles)->delete();
        DB::table('roles')->whereIn('id', $roles)->delete();
    }
};
