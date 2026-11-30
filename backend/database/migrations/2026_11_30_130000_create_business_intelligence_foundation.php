<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('analytics_sources')) {
            Schema::create('analytics_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('source_type');
                $table->string('status')->default('active')->index();
                $table->timestamp('last_attempted_at')->nullable();
                $table->timestamp('last_successful_at')->nullable();
                $table->date('available_from')->nullable();
                $table->date('available_to')->nullable();
                $table->json('supported_metrics')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kpi_definitions')) {
            Schema::create('kpi_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('data_source');
                $table->string('aggregation');
                $table->string('unit')->default('count');
                $table->string('currency_behavior')->default('none');
                $table->string('date_field')->nullable();
                $table->json('dimensions')->nullable();
                $table->string('required_permission')->nullable();
                $table->string('freshness')->default('live');
                $table->unsignedInteger('definition_version')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kpi_targets')) {
            Schema::create('kpi_targets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('kpi_definition_id')->constrained('kpi_definitions')->cascadeOnDelete();
                $table->decimal('target_value', 20, 6);
                $table->string('period_type');
                $table->date('period_start');
                $table->date('period_end');
                $table->string('department')->nullable();
                $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('actual_value', 20, 6)->nullable();
                $table->string('status')->default('active')->index();
                $table->timestamp('last_calculated_at')->nullable();
                $table->timestamps();
                $table->index(['kpi_definition_id', 'period_start', 'period_end']);
            });
        }

        if (! Schema::hasTable('bi_dashboards')) {
            Schema::create('bi_dashboards', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('visibility')->default('private');
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('template_id')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['owner_id', 'visibility', 'archived_at']);
            });
        }

        if (! Schema::hasTable('bi_dashboard_widgets')) {
            Schema::create('bi_dashboard_widgets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('dashboard_id')->constrained('bi_dashboards')->cascadeOnDelete();
                $table->string('widget_type');
                $table->string('title');
                $table->string('metric_key');
                $table->string('dimension')->nullable();
                $table->json('filters')->nullable();
                $table->json('layout')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['dashboard_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('bi_report_definitions')) {
            Schema::create('bi_report_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('status')->default('draft')->index();
                $table->json('configuration');
                $table->string('visibility')->default('private');
                $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['owner_id', 'status', 'visibility']);
            });
        }

        if (! Schema::hasTable('bi_report_runs')) {
            Schema::create('bi_report_runs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('report_definition_id')->constrained('bi_report_definitions')->cascadeOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('queued')->index();
                $table->string('format')->default('json');
                $table->json('result')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['report_definition_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('analytics_quality_issues')) {
            Schema::create('analytics_quality_issues', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('analytics_source_id')->nullable()->constrained('analytics_sources')->nullOnDelete();
                $table->string('severity')->default('warning')->index();
                $table->string('issue_type');
                $table->string('status')->default('open')->index();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->text('description');
                $table->text('recommended_action')->nullable();
                $table->timestamp('detected_at');
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['analytics_quality_issues', 'bi_report_runs', 'bi_report_definitions', 'bi_dashboard_widgets', 'bi_dashboards', 'kpi_targets', 'kpi_definitions', 'analytics_sources'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
