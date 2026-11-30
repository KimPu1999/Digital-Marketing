<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table): void {
                $table->id();
                $table->string('slug')->unique();
                $table->string('name');
                $table->string('driver');
                $table->string('base_url')->nullable();
                $table->string('credential_env')->nullable();
                $table->json('capabilities')->nullable();
                $table->json('settings')->nullable();
                $table->boolean('is_enabled')->default(false)->index();
                $table->timestamp('last_verified_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_models')) {
            Schema::create('ai_models', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
                $table->string('identifier');
                $table->string('display_name');
                $table->json('capabilities')->nullable();
                $table->unsignedInteger('max_input_tokens')->nullable();
                $table->unsignedInteger('max_output_tokens')->nullable();
                $table->json('pricing')->nullable();
                $table->string('default_use_case')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->unique(['provider_id', 'identifier']);
            });
        }

        if (! Schema::hasTable('ai_conversations')) {
            Schema::create('ai_conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('title')->default('New conversation');
                $table->string('visibility')->default('private')->index();
                $table->string('status')->default('active')->index();
                $table->json('context')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'client_id', 'status']);
            });
        }

        if (! Schema::hasTable('ai_messages')) {
            Schema::create('ai_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('role');
                $table->longText('content');
                $table->string('status')->default('completed')->index();
                $table->string('provider')->nullable();
                $table->string('model')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['ai_conversation_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_generations')) {
            Schema::create('ai_generations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
                $table->string('feature')->index();
                $table->string('provider')->nullable();
                $table->string('model')->nullable();
                $table->string('request_id')->nullable()->index();
                $table->string('idempotency_key')->nullable()->unique();
                $table->string('status')->default('pending')->index();
                $table->text('prompt_hash')->nullable();
                $table->longText('input_excerpt')->nullable();
                $table->longText('output')->nullable();
                $table->unsignedInteger('input_tokens')->nullable();
                $table->unsignedInteger('output_tokens')->nullable();
                $table->decimal('estimated_cost', 14, 8)->nullable();
                $table->string('currency', 3)->default('USD');
                $table->unsignedInteger('duration_ms')->nullable();
                $table->string('error_code')->nullable();
                $table->text('error_message')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['feature', 'status', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_prompt_templates')) {
            Schema::create('ai_prompt_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('slug')->unique();
                $table->string('name');
                $table->string('feature')->index();
                $table->unsignedInteger('version')->default(1);
                $table->text('system_instructions')->nullable();
                $table->text('template');
                $table->json('schema')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_brand_profiles')) {
            Schema::create('ai_brand_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->string('industry')->nullable();
                $table->string('language')->default('en');
                $table->json('profile')->nullable();
                $table->json('prohibited_terms')->nullable();
                $table->json('approved_claims')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->index(['client_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('ai_knowledge_bases')) {
            Schema::create('ai_knowledge_bases', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('name');
                $table->string('visibility')->default('internal')->index();
                $table->json('allowed_roles')->nullable();
                $table->string('status')->default('active')->index();
                $table->unsignedInteger('document_count')->default(0);
                $table->timestamps();
                $table->index(['client_id', 'visibility', 'status']);
            });
        }

        if (! Schema::hasTable('ai_documents')) {
            Schema::create('ai_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_knowledge_base_id')->constrained('ai_knowledge_bases')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->string('filename');
                $table->string('mime_type')->nullable();
                $table->string('storage_path');
                $table->string('checksum', 64)->index();
                $table->unsignedInteger('version')->default(1);
                $table->string('status')->default('queued')->index();
                $table->text('extracted_text')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
                $table->unique(['ai_knowledge_base_id', 'checksum']);
            });
        }

        if (! Schema::hasTable('ai_document_chunks')) {
            Schema::create('ai_document_chunks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_document_id')->constrained('ai_documents')->cascadeOnDelete();
                $table->unsignedInteger('chunk_index');
                $table->longText('content');
                $table->text('embedding')->nullable();
                $table->string('embedding_model')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['ai_document_id', 'chunk_index']);
            });
        }

        if (! Schema::hasTable('ai_approvals')) {
            Schema::create('ai_approvals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action_type')->index();
                $table->string('resource_type')->nullable();
                $table->unsignedBigInteger('resource_id')->nullable();
                $table->json('payload');
                $table->string('payload_hash', 64);
                $table->string('status')->default('pending')->index();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('decision_note')->nullable();
                $table->timestamps();
                $table->index(['resource_type', 'resource_id']);
            });
        }

        if (! Schema::hasTable('ai_usage_records')) {
            Schema::create('ai_usage_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_generation_id')->nullable()->constrained('ai_generations')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('provider')->nullable();
                $table->string('model')->nullable();
                $table->string('feature')->index();
                $table->string('request_id')->nullable()->index();
                $table->unsignedInteger('input_tokens')->nullable();
                $table->unsignedInteger('output_tokens')->nullable();
                $table->decimal('estimated_cost', 14, 8)->nullable();
                $table->string('currency', 3)->default('USD');
                $table->string('status')->default('completed')->index();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['feature', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_budget_limits')) {
            Schema::create('ai_budget_limits', function (Blueprint $table): void {
                $table->id();
                $table->string('scope_type');
                $table->unsignedBigInteger('scope_id')->nullable();
                $table->string('period')->default('monthly');
                $table->decimal('limit_amount', 14, 8);
                $table->string('currency', 3)->default('USD');
                $table->unsignedTinyInteger('warning_percent')->default(80);
                $table->boolean('hard_limit')->default(true);
                $table->boolean('is_enabled')->default(true);
                $table->timestamps();
                $table->unique(['scope_type', 'scope_id', 'period', 'currency']);
            });
        }

        if (! Schema::hasTable('ai_feedback')) {
            Schema::create('ai_feedback', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('ai_message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
                $table->foreignId('ai_generation_id')->nullable()->constrained('ai_generations')->nullOnDelete();
                $table->string('rating');
                $table->string('category')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index(['ai_message_id', 'ai_generation_id']);
            });
        }

        if (! Schema::hasTable('ai_agents')) {
            Schema::create('ai_agents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('instructions');
                $table->json('allowed_tools')->nullable();
                $table->json('settings')->nullable();
                $table->boolean('is_active')->default(false)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_agent_runs')) {
            Schema::create('ai_agent_runs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('status')->default('queued')->index();
                $table->string('idempotency_key')->unique();
                $table->json('input')->nullable();
                $table->json('output')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_tool_executions')) {
            Schema::create('ai_tool_executions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_agent_run_id')->constrained('ai_agent_runs')->cascadeOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('tool_name');
                $table->json('input')->nullable();
                $table->json('output')->nullable();
                $table->string('status')->default('requested')->index();
                $table->text('denial_reason')->nullable();
                $table->timestamp('executed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->boolean('is_sensitive')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['ai_settings', 'ai_tool_executions', 'ai_agent_runs', 'ai_agents', 'ai_feedback', 'ai_budget_limits', 'ai_usage_records', 'ai_approvals', 'ai_document_chunks', 'ai_documents', 'ai_knowledge_bases', 'ai_brand_profiles', 'ai_prompt_templates', 'ai_generations', 'ai_messages', 'ai_conversations', 'ai_models', 'ai_providers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
