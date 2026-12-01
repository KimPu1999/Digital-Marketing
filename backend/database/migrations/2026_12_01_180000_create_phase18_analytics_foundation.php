<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analytics_sources', function (Blueprint $table): void {
            if (! Schema::hasColumn('analytics_sources', 'client_id')) $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            if (! Schema::hasColumn('analytics_sources', 'public_tracking_id')) $table->string('public_tracking_id')->nullable()->unique();
            if (! Schema::hasColumn('analytics_sources', 'authorized_domains')) $table->json('authorized_domains')->nullable();
        });
        Schema::table('utm_links', function (Blueprint $table): void {
            if (! Schema::hasColumn('utm_links', 'utm_id')) $table->string('utm_id')->nullable()->after('campaign');
        });

        if (! Schema::hasTable('analytics_events')) {
            Schema::create('analytics_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('analytics_source_id')->constrained('analytics_sources')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('event_id', 120);
                $table->string('event_name', 80)->index();
                $table->string('visitor_id', 120)->nullable()->index();
                $table->string('session_id', 120)->nullable()->index();
                $table->timestamp('occurred_at')->index();
                $table->text('page_url')->nullable();
                $table->text('referrer')->nullable();
                $table->string('utm_source')->nullable()->index();
                $table->string('utm_medium')->nullable()->index();
                $table->string('utm_campaign')->nullable()->index();
                $table->string('utm_content')->nullable();
                $table->string('utm_term')->nullable();
                $table->string('utm_id')->nullable();
                $table->string('device_category')->nullable()->index();
                $table->string('country', 2)->nullable()->index();
                $table->string('consent_status')->default('unknown')->index();
                $table->json('properties')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
                $table->unique(['analytics_source_id', 'event_id']);
                $table->index(['client_id', 'occurred_at']);
            });
        }

        if (! Schema::hasTable('analytics_sessions')) {
            Schema::create('analytics_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('analytics_source_id')->constrained('analytics_sources')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('session_id', 120);
                $table->string('visitor_id', 120)->nullable()->index();
                $table->timestamp('started_at')->index();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('event_count')->default(0);
                $table->boolean('engaged')->default(false);
                $table->string('device_category')->nullable();
                $table->string('country', 2)->nullable();
                $table->timestamps();
                $table->unique(['analytics_source_id', 'session_id']);
            });
        }

        if (! Schema::hasTable('customer_touchpoints')) {
            Schema::create('customer_touchpoints', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('analytics_event_id')->nullable()->constrained('analytics_events')->nullOnDelete();
                $table->string('visitor_id', 120)->nullable()->index();
                $table->string('session_id', 120)->nullable();
                $table->string('channel')->nullable()->index();
                $table->string('source')->nullable();
                $table->string('campaign')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'occurred_at']);
            });
        }

        if (! Schema::hasTable('attribution_models')) {
            Schema::create('attribution_models', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('name');
                $table->string('model_type')->index();
                $table->json('configuration')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('attribution_results')) {
            Schema::create('attribution_results', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('attribution_model_id')->constrained('attribution_models')->cascadeOnDelete();
                $table->foreignId('conversion_event_id')->constrained('conversion_events')->cascadeOnDelete();
                $table->string('channel')->nullable();
                $table->string('campaign')->nullable();
                $table->decimal('credit', 20, 8)->default(0);
                $table->string('currency', 3)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['attribution_model_id', 'conversion_event_id', 'channel', 'campaign']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attribution_results');
        Schema::dropIfExists('attribution_models');
        Schema::dropIfExists('customer_touchpoints');
        Schema::dropIfExists('analytics_sessions');
        Schema::dropIfExists('analytics_events');
        Schema::table('analytics_sources', function (Blueprint $table): void {
            foreach (['client_id', 'public_tracking_id', 'authorized_domains'] as $column) if (Schema::hasColumn('analytics_sources', $column)) $table->dropColumn($column);
        });
        Schema::table('utm_links', function (Blueprint $table): void {
            if (Schema::hasColumn('utm_links', 'utm_id')) $table->dropColumn('utm_id');
        });
    }
};
