<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('performance_request_metrics')) {
            Schema::create('performance_request_metrics', function (Blueprint $table): void {
                $table->id();
                $table->string('request_id', 80)->nullable()->index();
                $table->string('route', 255)->index();
                $table->string('method', 10);
                $table->unsignedSmallInteger('status')->index();
                $table->decimal('duration_ms', 12, 3);
                $table->unsignedBigInteger('response_bytes')->nullable();
                $table->unsignedBigInteger('memory_peak_bytes')->nullable();
                $table->string('environment', 40)->nullable()->index();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
                $table->index(['route', 'occurred_at']);
            });
        }

        if (! Schema::hasTable('performance_slow_query_fingerprints')) {
            Schema::create('performance_slow_query_fingerprints', function (Blueprint $table): void {
                $table->id();
                $table->string('query_fingerprint', 64)->unique();
                $table->text('sql_structure');
                $table->string('module')->nullable()->index();
                $table->string('status')->default('open')->index();
                $table->unsignedBigInteger('execution_count')->default(0);
                $table->decimal('total_duration_ms', 14, 3)->default(0);
                $table->decimal('average_duration_ms', 12, 3)->default(0);
                $table->decimal('max_duration_ms', 12, 3)->default(0);
                $table->decimal('last_duration_ms', 12, 3)->default(0);
                $table->timestamp('last_observed_at')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('performance_alert_rules')) {
            Schema::create('performance_alert_rules', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('metric');
                $table->string('operator', 10);
                $table->decimal('threshold', 14, 3);
                $table->unsignedInteger('window_seconds')->default(300);
                $table->unsignedInteger('cooldown_seconds')->default(900);
                $table->string('severity')->default('warning');
                $table->boolean('enabled')->default(true)->index();
                $table->json('recipients')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('performance_alert_events')) {
            Schema::create('performance_alert_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('performance_alert_rule_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status')->default('open')->index();
                $table->decimal('observed_value', 14, 3)->nullable();
                $table->decimal('threshold', 14, 3)->nullable();
                $table->json('details')->nullable();
                $table->timestamp('triggered_at')->index();
                $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('performance_scheduler_runs')) {
            Schema::create('performance_scheduler_runs', function (Blueprint $table): void {
                $table->id();
                $table->string('command');
                $table->string('status')->index();
                $table->timestamp('started_at')->index();
                $table->timestamp('completed_at')->nullable();
                $table->decimal('duration_ms', 12, 3)->nullable();
                $table->text('error_message')->nullable();
                $table->text('output_summary')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('performance_web_vitals')) {
            Schema::create('performance_web_vitals', function (Blueprint $table): void {
                $table->id();
                $table->string('route', 255)->index();
                $table->decimal('lcp_ms', 12, 3)->nullable();
                $table->decimal('inp_ms', 12, 3)->nullable();
                $table->decimal('cls', 10, 5)->nullable();
                $table->string('device_class', 30)->nullable();
                $table->string('connection', 30)->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('performance_settings')) {
            Schema::create('performance_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['performance_settings', 'performance_web_vitals', 'performance_scheduler_runs', 'performance_alert_events', 'performance_alert_rules', 'performance_slow_query_fingerprints', 'performance_request_metrics'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
