<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automation_workflows', function (Blueprint $table): void {
            if (! Schema::hasColumn('automation_workflows', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('automation_workflows', 'published_at')) {
                $table->timestamp('published_at')->nullable()->index();
            }
            if (! Schema::hasColumn('automation_workflows', 'paused_at')) {
                $table->timestamp('paused_at')->nullable();
            }
            if (! Schema::hasColumn('automation_workflows', 'archived_at')) {
                $table->timestamp('archived_at')->nullable();
            }
            if (! Schema::hasColumn('automation_workflows', 'last_validated_at')) {
                $table->timestamp('last_validated_at')->nullable();
            }
        });

        Schema::table('automation_executions', function (Blueprint $table): void {
            if (! Schema::hasColumn('automation_executions', 'workflow_version')) $table->unsignedInteger('workflow_version')->default(1)->after('automation_workflow_id');
        });

        if (! Schema::hasTable('automation_versions')) {
            Schema::create('automation_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('automation_workflow_id')->constrained('automation_workflows')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->json('definition');
                $table->string('status')->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['automation_workflow_id', 'version']);
            });
        }

        if (! Schema::hasTable('automation_run_steps')) {
            Schema::create('automation_run_steps', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('automation_execution_id')->constrained('automation_executions')->cascadeOnDelete();
                $table->string('node_id');
                $table->string('node_type');
                $table->string('status')->default('pending')->index();
                $table->json('input')->nullable();
                $table->json('output')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
                $table->unique(['automation_execution_id', 'node_id']);
            });
        }

        if (! Schema::hasTable('automation_schedules')) {
            Schema::create('automation_schedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('automation_workflow_id')->constrained('automation_workflows')->cascadeOnDelete();
                $table->string('timezone')->default('UTC');
                $table->string('schedule_expression');
                $table->boolean('is_enabled')->default(true)->index();
                $table->timestamp('next_run_at')->nullable()->index();
                $table->timestamp('last_run_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('automation_templates')) {
            Schema::create('automation_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('category')->nullable()->index();
                $table->json('definition');
                $table->boolean('is_enabled')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_templates');
        Schema::dropIfExists('automation_schedules');
        Schema::dropIfExists('automation_run_steps');
        Schema::dropIfExists('automation_versions');
        Schema::table('automation_executions', function (Blueprint $table): void {
            if (Schema::hasColumn('automation_executions', 'workflow_version')) $table->dropColumn('workflow_version');
        });
        Schema::table('automation_workflows', function (Blueprint $table): void {
            foreach (['updated_by', 'published_at', 'paused_at', 'archived_at', 'last_validated_at'] as $column) {
                if (Schema::hasColumn('automation_workflows', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
