<?php

use App\Data\AiSchema;
use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabellen des Moduls nach KONZEPT-AI §6 (Vorlage: Prototyp docs/umsetzung/ai/datenbank.sql, angeglichen an DB-Standard 1.6). */
return new class extends Migration
{
    private const LEVELS = "in ('public', 'internal', 'confidential', 'sensitive')";

    private const KINDS = "in ('internal', 'ch_api', 'ch_gpu', 'foreign')";

    private const SCOPES = "in ('private', 'groups', 'organization')";

    /** @param Closure(Blueprint): void $columns */
    private function main(string $table, Closure $columns): void
    {
        Schema::create($table, function (Blueprint $t) use ($columns) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $columns($t);
            $t->timestampTz('created_at');
            $t->uuid('created_by_id')->nullable();
            $t->timestampTz('updated_at');
            $t->uuid('updated_by_id')->nullable();
            $t->integer('lock_version')->default(1);
        });
    }

    /** @param Closure(Blueprint): void $columns */
    private function link(string $table, Closure $columns): void
    {
        Schema::create($table, function (Blueprint $t) use ($columns) {
            $t->id();
            $t->uuid('organization_id')->index();
            $columns($t);
            $t->timestampTz('created_at');
            $t->uuid('created_by_id')->nullable();
        });
    }

    /** @param Closure(Blueprint): void $columns */
    private function helper(string $table, Closure $columns): void
    {
        Schema::create($table, function (Blueprint $t) use ($columns) {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $columns($t);
        });
    }

    public function up(): void
    {
        $this->accounts();
        $this->catalog();
        $this->knowledge();
        $this->chat();
        $this->checks();
        foreach (AiSchema::names() as $table) {
            if (Schema::hasTable($table)) {   // spätere Migrationen beschreiben ihre Tabellen selbst
                StrictSchema::comment($table);
            }
        }
    }

    private function accounts(): void
    {
        $this->main('ai_settings', function (Blueprint $t) {
            $t->string('display_name', 200);
            $t->string('postal_address', 300)->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email', 254)->nullable();
            $t->string('website', 300)->nullable();
            $t->string('model_instructions', 1000)->nullable();
            $t->integer('retention_days')->default(90);
            $t->string('default_protection_level', 20)->default('internal');
            $t->string('usage_logging', 20)->default('metadata');
            $t->boolean('personal_data_check')->default(true);
            $t->boolean('show_error_notice')->default(true);
            $t->unique('organization_id');
        });
        $this->main('roles', function (Blueprint $t) {
            $t->string('role_key', 40);
            $t->string('name', 100);
            $t->string('description', 300)->nullable();
            $t->boolean('is_fixed')->default(false);
            $t->boolean('is_assignable')->default(true);
            $t->unique(['organization_id', 'role_key']);
        });
        $this->helper('role_permissions', function (Blueprint $t) {
            $t->foreignUuid('role_id')->constrained('roles')->cascadeOnDelete();
            $t->string('permission', 60);
            $t->unique(['role_id', 'permission']);
        });
        $this->main('users', function (Blueprint $t) {
            $t->uuid('platform_id')->nullable()->unique();
            $t->string('name', 200);
            $t->string('email', 254);
            $t->string('password')->nullable();
            $t->string('remember_token', 100)->nullable();
            $t->foreignUuid('role_id')->index()->constrained('roles')->restrictOnDelete();
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestampTz('two_factor_confirmed_at')->nullable();
            $t->bigInteger('two_factor_last_step')->nullable();
            $t->boolean('is_blocked')->default(false);
            $t->boolean('is_demo')->default(false);
            $t->date('last_active_on')->nullable();
            $t->unique(['organization_id', 'email']);
        });
        $this->main('user_groups', function (Blueprint $t) {
            $t->string('name', 150);
            $t->string('description', 300)->nullable();
            $t->string('source', 20)->default('manual');
            $t->unique(['organization_id', 'name']);
        });
        $this->link('user_group_members', function (Blueprint $t) {
            $t->foreignUuid('user_group_id')->constrained('user_groups')->cascadeOnDelete();
            $t->foreignUuid('user_id')->index()->constrained('users')->cascadeOnDelete();
            $t->unique(['user_group_id', 'user_id']);
        });
    }

    private function catalog(): void
    {
        $this->main('inference_endpoints', function (Blueprint $t) {
            $t->string('name', 150);
            $t->string('endpoint_kind', 20);
            $t->string('location', 200)->nullable();
            $t->string('base_url', 500);
            $t->string('api_style', 20)->default('openai');
            $t->string('secret_reference', 60)->nullable();
            $t->string('infrastructure', 300)->nullable();
            $t->string('certifications', 300)->nullable();
            $t->boolean('subject_to_cloud_act')->default(false);
            $t->string('dpa_status', 20)->default('open');
            $t->string('max_protection_level', 20)->default('public');
            $t->string('approval_status', 20)->default('in_review');
            $t->date('approved_on')->nullable();
            $t->foreignUuid('approved_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $t->boolean('is_active')->default(false);
            $t->string('provider_url', 500)->nullable();
            $t->string('remarks', 1000)->nullable();
        });
        $this->helper('endpoint_checks', function (Blueprint $t) {
            $t->foreignUuid('inference_endpoint_id')->constrained('inference_endpoints')->cascadeOnDelete();
            $t->timestampTz('checked_at');
            $t->boolean('is_reachable');
            $t->integer('latency_ms')->nullable();
            $t->integer('gpu_load_percent')->nullable();
            $t->string('message', 300)->nullable();
            $t->index(['inference_endpoint_id', 'checked_at']);
        });
        $this->main('models', function (Blueprint $t) {
            $t->string('model_identifier', 200);
            $t->string('name', 150);
            $t->string('origin', 200)->nullable();
            $t->string('license', 200)->nullable();
            $t->string('parameter_size', 60)->nullable();
            $t->integer('context_tokens')->nullable();
            $t->string('model_card_url', 500)->nullable();
            $t->string('purpose', 20)->default('chat');
            $t->string('description', 500)->nullable();
            $t->boolean('is_enabled')->default(false);
            $t->unique(['organization_id', 'model_identifier']);
        });
        $this->helper('model_capabilities', function (Blueprint $t) {
            $t->foreignUuid('model_id')->constrained('models')->cascadeOnDelete();
            $t->string('capability', 20);
            $t->unique(['model_id', 'capability']);
        });
        $this->link('model_deployments', function (Blueprint $t) {
            $t->foreignUuid('model_id')->constrained('models')->cascadeOnDelete();
            $t->foreignUuid('inference_endpoint_id')->index()->constrained('inference_endpoints')->cascadeOnDelete();
            $t->string('remote_model_name', 200)->nullable();
            $t->integer('priority')->default(100);
            $t->unique(['model_id', 'inference_endpoint_id']);
        });
        $this->helper('default_models', function (Blueprint $t) {
            $t->string('protection_level', 20);
            $t->foreignUuid('model_id')->index()->constrained('models')->cascadeOnDelete();
            $t->unique(['organization_id', 'protection_level']);
        });
        $this->main('tools', function (Blueprint $t) {
            $t->string('name', 100);
            $t->string('tool_kind', 20);
            $t->string('description', 500)->nullable();
            $t->string('server_url', 500)->nullable();
            $t->string('secret_reference', 60)->nullable();
            $t->string('max_protection_level', 20)->default('public');
            $t->boolean('is_enabled')->default(false);
            $t->unique(['organization_id', 'name']);
        });
    }

    private function knowledge(): void
    {
        $this->main('knowledge_collections', function (Blueprint $t) {
            $t->foreignUuid('owner_id')->index()->constrained('users')->restrictOnDelete();
            $t->string('name', 150);
            $t->string('description', 500)->nullable();
            $t->string('protection_level', 20)->default('internal');
            $t->string('sharing_scope', 20)->default('private');
        });
        $this->main('knowledge_files', function (Blueprint $t) {
            $t->foreignUuid('knowledge_collection_id')->constrained('knowledge_collections')->cascadeOnDelete();
            $t->text('file_name');
            $t->string('mime_type', 150);
            $t->bigInteger('size_bytes');
            $t->string('storage_key', 200);
            $t->string('content_hash', 64);
            $t->string('index_status', 20)->default('pending');
            $t->integer('chunk_count')->default(0);
            $t->timestampTz('indexed_at')->nullable();
            $t->unique(['knowledge_collection_id', 'content_hash']);
        });
        $this->helper('knowledge_chunks', function (Blueprint $t) {
            $t->foreignUuid('knowledge_file_id')->constrained('knowledge_files')->cascadeOnDelete();
            $t->integer('position');
            $t->string('location_label', 100)->nullable();
            $t->text('content');
            $t->foreignUuid('embedding_model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->text('embedding')->nullable();
            $t->unique(['knowledge_file_id', 'position']);
        });
        $this->main('assistants', function (Blueprint $t) {
            $t->foreignUuid('owner_id')->index()->constrained('users')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('symbol', 8)->nullable();
            $t->string('description', 300)->nullable();
            $t->string('instructions', 4000)->nullable();
            $t->foreignUuid('model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->string('protection_level', 20)->default('internal');
            $t->boolean('web_search')->default(false);
            $t->jsonb('starters')->default('[]');
            $t->string('sharing_scope', 20)->default('private');
        });
        $this->link('assistant_collections', function (Blueprint $t) {
            $t->foreignUuid('assistant_id')->constrained('assistants')->cascadeOnDelete();
            $t->foreignUuid('knowledge_collection_id')->index()->constrained('knowledge_collections')->cascadeOnDelete();
            $t->unique(['assistant_id', 'knowledge_collection_id']);
        });
        $this->helper('group_shares', function (Blueprint $t) {
            $t->foreignUuid('user_group_id')->index()->constrained('user_groups')->cascadeOnDelete();
            $t->foreignUuid('assistant_id')->nullable()->index()->constrained('assistants')->cascadeOnDelete();
            $t->foreignUuid('knowledge_collection_id')->nullable()->index()->constrained('knowledge_collections')->cascadeOnDelete();
        });
        $this->link('favorites', function (Blueprint $t) {
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('assistant_id')->index()->constrained('assistants')->cascadeOnDelete();
            $t->unique(['user_id', 'assistant_id']);
        });
    }

    private function chat(): void
    {
        $this->main('conversations', function (Blueprint $t) {
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->text('title');
            $t->foreignUuid('model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->foreignUuid('assistant_id')->nullable()->index()->constrained('assistants')->nullOnDelete();
            $t->string('protection_level', 20);
            $t->boolean('web_search')->default(false);
            $t->boolean('is_pinned')->default(false);
            $t->timestampTz('last_activity_at');
            $t->index(['user_id', 'last_activity_at']);
            $t->index(['is_pinned', 'last_activity_at']);
        });
        $this->link('conversation_collections', function (Blueprint $t) {
            $t->foreignUuid('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $t->foreignUuid('knowledge_collection_id')->index()->constrained('knowledge_collections')->cascadeOnDelete();
            $t->unique(['conversation_id', 'knowledge_collection_id']);
        });
        $this->helper('messages', function (Blueprint $t) {
            $t->foreignUuid('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $t->integer('position');
            $t->string('author_role', 20);
            $t->text('content');
            $t->foreignUuid('model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->string('model_label', 150)->nullable();
            $t->foreignUuid('inference_endpoint_id')->nullable()->index()->constrained('inference_endpoints')->nullOnDelete();
            $t->string('endpoint_label', 400)->nullable();
            $t->string('endpoint_kind', 20)->nullable();
            $t->jsonb('tools_used')->default('[]');
            $t->integer('input_tokens')->nullable();
            $t->integer('output_tokens')->nullable();
            $t->integer('duration_ms')->nullable();
            $t->string('finish_reason', 20)->nullable();
            $t->string('feedback', 20)->nullable();
            $t->string('feedback_reason', 20)->nullable();
            $t->text('feedback_comment')->nullable();
            $t->timestampTz('created_at');
            $t->unique(['conversation_id', 'position']);
        });
        $this->helper('message_attachments', function (Blueprint $t) {
            $t->foreignUuid('user_id')->index()->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('message_id')->nullable()->index()->constrained('messages')->cascadeOnDelete();
            $t->text('file_name');
            $t->string('mime_type', 150);
            $t->bigInteger('size_bytes');
            $t->string('storage_key', 200);
            $t->text('extracted_text')->nullable();
            $t->timestampTz('created_at');
        });
        $this->helper('message_sources', function (Blueprint $t) {
            $t->foreignUuid('message_id')->constrained('messages')->cascadeOnDelete();
            $t->integer('position');
            $t->foreignUuid('knowledge_chunk_id')->nullable()->index()->constrained('knowledge_chunks')->nullOnDelete();
            $t->text('title');
            $t->string('location_label', 100)->nullable();
            $t->text('url')->nullable();
            $t->unique(['message_id', 'position']);
        });
        Schema::create('usage_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->uuid('organization_id');
            $t->timestampTz('occurred_at');
            $t->foreignUuid('model_id')->nullable()->index()->constrained('models')->nullOnDelete();
            $t->foreignUuid('inference_endpoint_id')->nullable()->index()->constrained('inference_endpoints')->nullOnDelete();
            $t->string('protection_level', 20);
            $t->integer('input_tokens')->default(0);
            $t->integer('output_tokens')->default(0);
            $t->integer('duration_ms')->nullable();
            $t->string('outcome', 20);
            $t->boolean('personal_data_hint')->default(false);
            $t->index(['organization_id', 'occurred_at']);
        });
    }

    private function checks(): void
    {
        $rules = [
            'ai_settings' => ['retention' => 'retention_days between 1 and 365', 'level' => 'default_protection_level '.self::LEVELS, 'logging' => "usage_logging in ('metadata', 'off')"],
            'user_groups' => ['source' => "source in ('manual', 'ident')"],
            'inference_endpoints' => [
                'kind' => 'endpoint_kind '.self::KINDS, 'style' => "api_style in ('openai', 'demo')",
                'dpa' => "dpa_status in ('not_needed', 'open', 'in_review', 'signed')", 'level' => 'max_protection_level '.self::LEVELS,
                'approval' => "approval_status in ('in_review', 'approved', 'rejected')",
                'active' => "not is_active or approval_status = 'approved'",
                // KONZEPT-AI §2: besonders schützenswert nur intern, Anbieter nur mit Vertrag, ausserhalb der Schweiz nie
                'sensitive' => "max_protection_level <> 'sensitive' or endpoint_kind = 'internal'",
                'contract' => "not is_active or endpoint_kind = 'internal' or dpa_status = 'signed'",
                'foreign' => "endpoint_kind <> 'foreign' or approval_status <> 'approved'",
            ],
            'endpoint_checks' => ['gpu' => 'gpu_load_percent between 0 and 100'],
            'models' => ['purpose' => "purpose in ('chat', 'embedding', 'transcription')"],
            'model_capabilities' => ['capability' => "capability in ('text', 'reasoning', 'code', 'vision', 'multilingual', 'fast', 'tools', 'embedding', 'speech')"],
            'default_models' => ['level' => 'protection_level '.self::LEVELS],
            'tools' => ['kind' => "tool_kind in ('web_search', 'eduksx', 'mcp')", 'level' => 'max_protection_level '.self::LEVELS, 'web' => "tool_kind <> 'web_search' or max_protection_level = 'public'"],
            'knowledge_collections' => ['level' => 'protection_level '.self::LEVELS, 'scope' => 'sharing_scope '.self::SCOPES],
            'knowledge_files' => ['status' => "index_status in ('pending', 'indexing', 'indexed', 'no_text', 'failed')"],
            'assistants' => ['level' => 'protection_level '.self::LEVELS, 'scope' => 'sharing_scope '.self::SCOPES, 'web' => "not web_search or protection_level = 'public'"],
            'group_shares' => ['target' => 'num_nonnulls(assistant_id, knowledge_collection_id) = 1'],
            'conversations' => ['level' => 'protection_level '.self::LEVELS, 'web' => "not web_search or protection_level = 'public'"],
            'messages' => [
                'role' => "author_role in ('user', 'assistant')", 'kind' => 'endpoint_kind '.self::KINDS,
                'finish' => "finish_reason in ('complete', 'length', 'stopped', 'error')", 'feedback' => "feedback in ('helpful', 'not_helpful')",
                'reason' => "feedback_reason in ('wrong', 'incomplete', 'tone', 'not_useful', 'other')",
            ],
            'usage_events' => ['level' => 'protection_level '.self::LEVELS, 'outcome' => "outcome in ('ok', 'stopped', 'error', 'blocked')"],
        ];
        foreach ($rules as $table => $checks) {
            $named = [];
            foreach ($checks as $name => $expression) {
                $named["{$table}_{$name}_check"] = $expression;
            }
            StrictSchema::harden($table, $named);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(AiSchema::names()) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
