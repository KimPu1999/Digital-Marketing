<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_planning_budgets')) {
            Schema::create('finance_planning_budgets', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->string('name');
                $table->string('budget_type')->index();
                $table->string('status')->default('draft')->index();
                $table->unsignedSmallInteger('fiscal_year')->index();
                $table->date('period_start');
                $table->date('period_end');
                $table->char('currency', 3)->index();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('department')->nullable()->index();
                $table->string('cost_center')->nullable()->index();
                $table->string('control_policy')->default('advisory');
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
                $table->index(['fiscal_year', 'status', 'currency']);
            });
        }

        if (! Schema::hasTable('finance_planning_budget_lines')) {
            Schema::create('finance_planning_budget_lines', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('budget_id')->constrained('finance_planning_budgets')->cascadeOnDelete();
                $table->string('category');
                $table->string('account_reference')->nullable();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->string('cost_center')->nullable()->index();
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('quantity', 18, 4)->nullable();
                $table->decimal('unit_cost', 18, 4)->nullable();
                $table->decimal('amount', 18, 2);
                $table->text('assumption')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['budget_id', 'period_start', 'period_end']);
                $table->index(['project_id', 'campaign_id']);
            });
        }

        if (! Schema::hasTable('finance_planning_budget_revisions')) {
            Schema::create('finance_planning_budget_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('budget_id')->constrained('finance_planning_budgets')->cascadeOnDelete();
                $table->string('event_type');
                $table->unsignedInteger('version');
                $table->decimal('total_amount', 18, 2)->default(0);
                $table->string('from_status')->nullable();
                $table->string('to_status')->nullable();
                $table->text('reason')->nullable();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['budget_id', 'version']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_planning_budget_revisions');
        Schema::dropIfExists('finance_planning_budget_lines');
        Schema::dropIfExists('finance_planning_budgets');
    }
};
