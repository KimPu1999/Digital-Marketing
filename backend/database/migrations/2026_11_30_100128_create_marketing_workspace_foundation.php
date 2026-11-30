<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('identifier')->unique();
            $table->string('name');
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('campaign_type')->index();
            $table->text('description')->nullable();
            $table->json('objectives')->nullable();
            $table->json('channels')->nullable();
            $table->json('target_audience')->nullable();
            $table->text('strategy')->nullable();
            $table->text('content_requirements')->nullable();
            $table->foreignId('campaign_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority')->default('medium');
            $table->string('status')->default('draft')->index();
            $table->string('external_status')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->json('expected_results')->nullable();
            $table->json('kpi_targets')->nullable();
            $table->json('external_references')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('customer_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'status']);
            $table->index(['project_id', 'status']);
        });
        Schema::create('campaign_objectives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->string('metric');
            $table->decimal('target_value', 18, 4);
            $table->decimal('actual_value', 18, 4)->nullable();
            $table->string('measurement_period')->nullable();
            $table->string('data_source')->default('manual');
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'metric']);
        });
        Schema::create('campaign_channels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->string('channel');
            $table->json('configuration')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'channel']);
        });
        Schema::create('campaign_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role')->default('member');
            $table->timestamps();
            $table->unique(['campaign_id', 'user_id']);
        });
        Schema::create('campaign_budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->unique()->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->decimal('approved_budget', 14, 2)->default(0);
            $table->decimal('daily_limit', 14, 2)->nullable();
            $table->decimal('actual_spend', 14, 2)->default(0);
            $table->decimal('attributed_value', 14, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->unsignedTinyInteger('warning_threshold')->default(80);
            $table->unsignedTinyInteger('critical_threshold')->default(95);
            $table->timestamps();
        });
        Schema::create('campaign_budget_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->decimal('previous_budget', 14, 2);
            $table->decimal('new_budget', 14, 2);
            $table->string('currency', 3);
            $table->text('reason');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('campaign_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->string('channel')->nullable();
            $table->date('metric_date');
            $table->string('metric')->index();
            $table->decimal('value', 20, 6);
            $table->string('currency', 3)->nullable();
            $table->string('data_source')->default('manual');
            $table->string('provider_account_ref')->nullable();
            $table->timestamp('synchronized_at')->nullable();
            $table->json('dimensions')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'channel', 'metric_date', 'metric', 'data_source']);
            $table->index(['campaign_id', 'metric_date']);
        });
        Schema::create('campaign_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->string('approval_type');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('resource_version')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('decision_notes')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
        Schema::create('campaign_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type');
            $table->text('description');
            $table->json('properties')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'created_at']);
        });

        Schema::create('seo_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('name');
            $table->string('domain');
            $table->string('verification_status')->default('not_connected');
            $table->string('search_market')->nullable();
            $table->string('language', 10)->nullable();
            $table->string('device')->default('all');
            $table->json('objectives')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'domain']);
        });
        Schema::create('seo_keywords', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_project_id')->constrained('seo_projects')->cascadeOnDelete();
            $table->string('keyword');
            $table->string('search_market')->nullable();
            $table->string('language', 10)->nullable();
            $table->string('search_intent')->nullable();
            $table->decimal('search_volume', 14, 2)->nullable();
            $table->decimal('difficulty', 6, 2)->nullable();
            $table->decimal('estimated_cpc', 14, 2)->nullable();
            $table->string('target_url')->nullable();
            $table->string('priority')->default('medium');
            $table->string('category')->nullable();
            $table->string('data_provider')->default('manual');
            $table->boolean('tracking_enabled')->default(false);
            $table->timestamps();
            $table->index(['seo_project_id', 'keyword']);
        });
        Schema::create('seo_rankings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_keyword_id')->constrained('seo_keywords')->cascadeOnDelete();
            $table->string('search_engine')->default('google');
            $table->string('location')->nullable();
            $table->string('device')->default('desktop');
            $table->decimal('position', 8, 2)->nullable();
            $table->string('ranking_url')->nullable();
            $table->date('measured_on');
            $table->string('data_provider')->default('manual');
            $table->timestamps();
            $table->index(['seo_keyword_id', 'measured_on']);
        });
        Schema::create('seo_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_project_id')->constrained('seo_projects')->cascadeOnDelete();
            $table->string('target_url');
            $table->string('status')->default('awaiting_authorization');
            $table->string('data_source')->default('manual');
            $table->unsignedInteger('issue_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('seo_audit_issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seo_audit_id')->constrained('seo_audits')->cascadeOnDelete();
            $table->string('check_type');
            $table->string('severity')->default('medium');
            $table->string('status')->default('open');
            $table->string('url')->nullable();
            $table->text('title');
            $table->text('recommendation')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('project_task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketing_integrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('provider');
            $table->string('account_ref')->nullable();
            $table->string('display_name')->nullable();
            $table->string('status')->default('disconnected');
            $table->json('granted_permissions')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('connection_error')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'provider', 'account_ref']);
        });
        Schema::create('marketing_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_integration_id')->nullable()->constrained('marketing_integrations')->nullOnDelete();
            $table->string('provider');
            $table->string('resource');
            $table->string('status')->index();
            $table->unsignedInteger('records_processed')->default(0);
            $table->unsignedInteger('records_created')->default(0);
            $table->unsignedInteger('records_updated')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
        Schema::create('social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('marketing_integration_id')->nullable()->constrained('marketing_integrations')->nullOnDelete();
            $table->string('platform');
            $table->string('external_account_id');
            $table->string('display_name')->nullable();
            $table->string('account_type')->nullable();
            $table->string('connection_status')->default('connection_required');
            $table->json('granted_permissions')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'external_account_id']);
        });
        Schema::create('social_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('title');
            $table->text('caption')->nullable();
            $table->json('media')->nullable();
            $table->json('hashtags')->nullable();
            $table->string('link_url')->nullable();
            $table->string('cta')->nullable();
            $table->json('platforms')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('timezone')->default('Asia/Yangon');
            $table->foreignId('content_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
        Schema::create('social_post_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('social_post_id')->constrained('social_posts')->cascadeOnDelete();
            $table->string('platform');
            $table->date('metric_date');
            $table->string('metric');
            $table->decimal('value', 20, 6);
            $table->string('data_source')->default('manual');
            $table->timestamp('synchronized_at')->nullable();
            $table->timestamps();
            $table->unique(['social_post_id', 'platform', 'metric_date', 'metric', 'data_source']);
        });
        Schema::create('marketing_content_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->foreignId('social_post_id')->nullable()->constrained('social_posts')->nullOnDelete();
            $table->string('content_type');
            $table->string('title');
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status')->default('draft')->index();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketing_audiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('definition')->nullable();
            $table->boolean('consent_required')->default(true);
            $table->string('status')->default('draft');
            $table->string('external_reference')->nullable();
            $table->timestamps();
        });
        Schema::create('marketing_experiments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->string('name');
            $table->text('hypothesis')->nullable();
            $table->string('primary_metric');
            $table->json('variants')->nullable();
            $table->string('status')->default('draft');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
        Schema::create('conversion_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('event_name');
            $table->string('source')->nullable();
            $table->string('external_event_id')->nullable();
            $table->timestamp('occurred_at');
            $table->decimal('value', 14, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->json('attribution')->nullable();
            $table->timestamps();
            $table->unique(['source', 'external_event_id']);
        });
        Schema::create('utm_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->string('name');
            $table->text('destination_url');
            $table->string('source');
            $table->string('medium');
            $table->string('campaign');
            $table->string('term')->nullable();
            $table->string('content')->nullable();
            $table->string('short_code')->unique();
            $table->timestamps();
        });

        Schema::create('email_subscribers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('email')->index();
            $table->string('name')->nullable();
            $table->string('consent_status')->default('unknown')->index();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('source')->nullable();
            $table->json('attributes')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'email']);
        });
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->longText('html_body');
            $table->longText('text_body')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('email_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('email_templates')->nullOnDelete();
            $table->string('name');
            $table->string('subject');
            $table->json('segment')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('email_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained('email_campaigns')->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained('email_subscribers')->cascadeOnDelete();
            $table->string('event');
            $table->timestamp('occurred_at');
            $table->string('provider_event_id')->nullable();
            $table->timestamps();
            $table->unique(['email_campaign_id', 'subscriber_id', 'event', 'provider_event_id']);
        });
        Schema::create('email_suppressions', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('reason');
            $table->timestamp('suppressed_at');
            $table->timestamps();
        });
        Schema::create('automation_workflows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('trigger')->nullable();
            $table->json('steps')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('automation_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('automation_workflow_id')->constrained('automation_workflows')->cascadeOnDelete();
            $table->string('idempotency_key')->unique();
            $table->string('status')->default('queued')->index();
            $table->json('context')->nullable();
            $table->unsignedInteger('steps_completed')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
        Schema::create('marketing_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->string('report_type');
            $table->string('title');
            $table->date('period_start');
            $table->date('period_end');
            $table->json('data_sources')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('marketing_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('provider_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider');
            $table->string('event_id');
            $table->string('event_type')->nullable();
            $table->json('payload');
            $table->string('status')->default('received');
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        foreach (['provider_webhook_events', 'marketing_settings', 'marketing_reports', 'automation_executions', 'automation_workflows', 'email_suppressions', 'email_events', 'email_campaigns', 'email_templates', 'email_subscribers', 'utm_links', 'conversion_events', 'marketing_experiments', 'marketing_audiences', 'marketing_content_items', 'social_post_metrics', 'social_posts', 'social_accounts', 'marketing_sync_logs', 'marketing_integrations', 'seo_audit_issues', 'seo_audits', 'seo_rankings', 'seo_keywords', 'seo_projects', 'campaign_activities', 'campaign_approvals', 'campaign_metrics', 'campaign_budget_revisions', 'campaign_budgets', 'campaign_members', 'campaign_channels', 'campaign_objectives', 'marketing_campaigns'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
