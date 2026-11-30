<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('project_categories')) {
            Schema::create('project_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_templates')) {
            Schema::create('project_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->json('objectives')->nullable();
                $table->json('deliverables')->nullable();
                $table->string('status')->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('project_template_tasks')) {
            Schema::create('project_template_tasks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_template_id')->constrained('project_templates')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('project_template_tasks')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('priority')->default('medium');
                $table->unsignedInteger('estimated_hours')->nullable();
                $table->unsignedInteger('due_offset_days')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_milestone')->default(false);
                $table->timestamps();
                $table->index(['project_template_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table): void {
                $table->id();
                $table->string('identifier')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('deal_id')->nullable()->constrained('deals')->nullOnDelete();
                $table->foreignId('project_category_id')->nullable()->constrained('project_categories')->nullOnDelete();
                $table->foreignId('project_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('priority')->default('medium')->index();
                $table->string('status')->default('draft')->index();
                $table->date('start_date')->nullable();
                $table->date('expected_end_date')->nullable();
                $table->date('actual_completion_date')->nullable();
                $table->decimal('estimated_hours', 10, 2)->nullable();
                $table->decimal('approved_budget', 14, 2)->nullable();
                $table->string('currency', 3)->default('USD');
                $table->string('progress_method')->default('task_completion');
                $table->json('service_ids')->nullable();
                $table->json('objectives')->nullable();
                $table->json('scope')->nullable();
                $table->json('deliverables')->nullable();
                $table->text('internal_notes')->nullable();
                $table->text('customer_summary')->nullable();
                $table->json('tags')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('archived_at')->nullable();
                $table->softDeletes();
                $table->timestamps();
                $table->index(['status', 'expected_end_date']);
                $table->index(['client_id', 'status']);
            });
        }

        if (! Schema::hasTable('project_status_histories')) {
            Schema::create('project_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_members')) {
            Schema::create('project_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role')->default('member');
                $table->text('responsibilities')->nullable();
                $table->date('starts_at')->nullable();
                $table->date('ends_at')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
                $table->unique(['project_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('project_milestones')) {
            Schema::create('project_milestones', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->date('target_date')->nullable()->index();
                $table->date('completed_at')->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('planned')->index();
                $table->boolean('requires_approval')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['project_id', 'status']);
            });
        }

        if (! Schema::hasTable('project_tasks')) {
            Schema::create('project_tasks', function (Blueprint $table): void {
                $table->id();
                $table->string('identifier')->unique();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('parent_task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
                $table->foreignId('milestone_id')->nullable()->constrained('project_milestones')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('status')->default('backlog')->index();
                $table->string('priority')->default('medium')->index();
                $table->string('category')->nullable();
                $table->date('start_date')->nullable();
                $table->date('due_date')->nullable()->index();
                $table->decimal('estimated_hours', 10, 2)->nullable();
                $table->unsignedTinyInteger('completion_percentage')->default(0);
                $table->boolean('customer_visible')->default(false);
                $table->json('labels')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['project_id', 'status', 'due_date']);
            });
        }

        if (! Schema::hasTable('task_assignees')) {
            Schema::create('task_assignees', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role')->default('assignee');
                $table->timestamps();
                $table->unique(['task_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('task_dependencies')) {
            Schema::create('task_dependencies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
                $table->foreignId('depends_on_task_id')->constrained('project_tasks')->cascadeOnDelete();
                $table->string('dependency_type')->default('finish_to_start');
                $table->timestamps();
                $table->unique(['task_id', 'depends_on_task_id']);
            });
        }

        if (! Schema::hasTable('task_status_histories')) {
            Schema::create('task_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('task_checklists')) {
            Schema::create('task_checklists', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
                $table->string('name');
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('task_checklist_items')) {
            Schema::create('task_checklist_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('checklist_id')->constrained('task_checklists')->cascadeOnDelete();
                $table->string('label');
                $table->boolean('is_completed')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_time_entries')) {
            Schema::create('project_time_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('started_at');
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('duration_minutes')->default(0);
                $table->text('work_description')->nullable();
                $table->boolean('is_billable')->default(true);
                $table->string('approval_status')->default('draft')->index();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['project_id', 'user_id', 'started_at']);
            });
        }

        if (! Schema::hasTable('project_active_timers')) {
            Schema::create('project_active_timers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
                $table->timestamp('started_at');
                $table->timestamp('paused_at')->nullable();
                $table->unsignedInteger('paused_minutes')->default(0);
                $table->string('status')->default('running');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_timesheets')) {
            Schema::create('project_timesheets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('period_start');
                $table->date('period_end');
                $table->string('status')->default('draft')->index();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
                $table->unique(['project_id', 'user_id', 'period_start', 'period_end']);
            });
        }

        if (! Schema::hasTable('project_budgets')) {
            Schema::create('project_budgets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->unique()->constrained('projects')->cascadeOnDelete();
                $table->decimal('original_budget', 14, 2)->default(0);
                $table->decimal('revised_budget', 14, 2)->default(0);
                $table->decimal('estimated_labor_cost', 14, 2)->default(0);
                $table->decimal('approved_actual_labor_cost', 14, 2)->default(0);
                $table->decimal('estimated_expense_cost', 14, 2)->default(0);
                $table->decimal('approved_actual_expense_cost', 14, 2)->default(0);
                $table->decimal('committed_cost', 14, 2)->default(0);
                $table->string('currency', 3)->default('USD');
                $table->unsignedTinyInteger('warning_threshold')->default(80);
                $table->unsignedTinyInteger('critical_threshold')->default(90);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_budget_revisions')) {
            Schema::create('project_budget_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->decimal('previous_budget', 14, 2)->default(0);
                $table->decimal('new_budget', 14, 2)->default(0);
                $table->text('reason');
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_expenses')) {
            Schema::create('project_expenses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->string('category');
                $table->text('description');
                $table->decimal('amount', 14, 2);
                $table->string('currency', 3);
                $table->string('status')->default('submitted')->index();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_documents')) {
            Schema::create('project_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('disk')->default('local');
                $table->string('path');
                $table->string('mime_type');
                $table->unsignedBigInteger('size');
                $table->string('visibility')->default('internal')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_deliverables')) {
            Schema::create('project_deliverables', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('milestone_id')->nullable()->constrained('project_milestones')->nullOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->date('due_date')->nullable();
                $table->string('status')->default('planned')->index();
                $table->boolean('required')->default(false);
                $table->boolean('customer_visible')->default(false);
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_deliverable_versions')) {
            Schema::create('project_deliverable_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('deliverable_id')->constrained('project_deliverables')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('disk')->default('local');
                $table->string('path');
                $table->string('mime_type');
                $table->unsignedBigInteger('size');
                $table->string('status')->default('submitted')->index();
                $table->text('review_notes')->nullable();
                $table->timestamps();
                $table->unique(['deliverable_id', 'version']);
            });
        }

        if (! Schema::hasTable('project_approvals')) {
            Schema::create('project_approvals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('approvable_type');
                $table->unsignedBigInteger('approvable_id');
                $table->string('approval_type');
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('pending')->index();
                $table->unsignedInteger('resource_version')->nullable();
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->text('decision_notes')->nullable();
                $table->timestamps();
                $table->index(['approvable_type', 'approvable_id']);
            });
        }

        if (! Schema::hasTable('project_change_requests')) {
            Schema::create('project_change_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('title');
                $table->text('description');
                $table->text('reason')->nullable();
                $table->decimal('budget_impact', 14, 2)->default(0);
                $table->integer('timeline_impact_days')->default(0);
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('pending')->index();
                $table->text('decision_notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_risks')) {
            Schema::create('project_risks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('category')->nullable();
                $table->unsignedTinyInteger('probability')->default(1);
                $table->unsignedTinyInteger('impact')->default(1);
                $table->unsignedTinyInteger('severity')->default(1);
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('review_date')->nullable();
                $table->string('status')->default('open')->index();
                $table->text('mitigation_plan')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_issues')) {
            Schema::create('project_issues', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('severity')->default('medium');
                $table->string('priority')->default('medium');
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('target_resolution_date')->nullable();
                $table->text('resolution_notes')->nullable();
                $table->string('status')->default('open')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_activities')) {
            Schema::create('project_activities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_type')->index();
                $table->text('description')->nullable();
                $table->json('properties')->nullable();
                $table->timestamps();
                $table->index(['project_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('project_settings')) {
            Schema::create('project_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('key');
                $table->json('value')->nullable();
                $table->timestamps();
                $table->unique(['project_id', 'key']);
            });
        }

        if (! Schema::hasTable('project_recurring_tasks')) {
            Schema::create('project_recurring_tasks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('frequency')->default('weekly');
                $table->unsignedInteger('interval')->default(1);
                $table->date('starts_on');
                $table->date('ends_on')->nullable();
                $table->string('timezone')->default('Asia/Yangon');
                $table->date('next_run_on')->nullable()->index();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $defaults = [
            ['name' => 'Search Engine Optimization', 'slug' => 'search-engine-optimization'],
            ['name' => 'Social Media Marketing', 'slug' => 'social-media-marketing'],
            ['name' => 'Google Ads', 'slug' => 'google-ads'],
            ['name' => 'Website Development', 'slug' => 'website-development'],
            ['name' => 'Branding and Graphic Design', 'slug' => 'branding-and-graphic-design'],
            ['name' => 'Custom Project', 'slug' => 'custom-project'],
        ];
        foreach ($defaults as $category) {
            DB::table('project_categories')->updateOrInsert(['slug' => $category['slug']], $category + ['created_at' => now(), 'updated_at' => now()]);
            DB::table('project_templates')->updateOrInsert(['slug' => $category['slug']], ['name' => $category['name'], 'description' => 'Starter template for '.$category['name'], 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['project_recurring_tasks', 'project_settings', 'project_activities', 'project_issues', 'project_risks', 'project_change_requests', 'project_approvals', 'project_deliverable_versions', 'project_deliverables', 'project_documents', 'project_expenses', 'project_budget_revisions', 'project_budgets', 'project_timesheets', 'project_active_timers', 'project_time_entries', 'task_checklist_items', 'task_checklists', 'task_status_histories', 'task_dependencies', 'task_assignees', 'project_tasks', 'project_milestones', 'project_members', 'project_status_histories', 'projects', 'project_template_tasks', 'project_templates', 'project_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
