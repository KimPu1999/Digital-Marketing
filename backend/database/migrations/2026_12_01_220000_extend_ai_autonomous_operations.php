<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_agents')) {
            Schema::table('ai_agents', function (Blueprint $table): void {
                if (! Schema::hasColumn('ai_agents', 'category')) $table->string('category')->nullable()->after('slug');
                if (! Schema::hasColumn('ai_agents', 'status')) $table->string('status')->default('draft')->index()->after('instructions');
                if (! Schema::hasColumn('ai_agents', 'automation_level')) $table->string('automation_level')->default('assistive')->after('status');
                if (! Schema::hasColumn('ai_agents', 'limits')) $table->json('limits')->nullable()->after('settings');
                if (! Schema::hasColumn('ai_agents', 'approval_policy')) $table->json('approval_policy')->nullable()->after('limits');
                if (! Schema::hasColumn('ai_agents', 'published_version')) $table->unsignedInteger('published_version')->nullable()->after('approval_policy');
            });
        }

        if (! Schema::hasTable('ai_agent_versions')) {
            Schema::create('ai_agent_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_agent_id')->constrained('ai_agents')->cascadeOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->json('configuration');
                $table->string('status')->default('draft')->index();
                $table->text('change_note')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['ai_agent_id', 'version']);
            });
        }

        if (! Schema::hasTable('ai_tool_definitions')) {
            Schema::create('ai_tool_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('slug')->unique();
                $table->string('name');
                $table->string('risk_level')->default('read')->index();
                $table->json('input_schema')->nullable();
                $table->json('capabilities')->nullable();
                $table->boolean('requires_approval')->default(false);
                $table->boolean('is_enabled')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_execution_events')) {
            Schema::create('ai_execution_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ai_agent_run_id')->nullable()->constrained('ai_agent_runs')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('event_type')->index();
                $table->string('status')->default('recorded');
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['ai_agent_run_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_execution_events');
        Schema::dropIfExists('ai_tool_definitions');
        Schema::dropIfExists('ai_agent_versions');
        if (Schema::hasTable('ai_agents')) {
            Schema::table('ai_agents', function (Blueprint $table): void {
                foreach (['category', 'status', 'automation_level', 'limits', 'approval_policy', 'published_version'] as $column) {
                    if (Schema::hasColumn('ai_agents', $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
