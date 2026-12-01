<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('deployment_releases')) {
            Schema::create('deployment_releases', function (Blueprint $table): void {
                $table->id();
                $table->string('version')->index();
                $table->string('commit_sha')->nullable()->index();
                $table->string('environment')->index();
                $table->string('status')->default('prepared')->index();
                $table->timestamp('deployed_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_health_checks')) {
            Schema::create('system_health_checks', function (Blueprint $table): void {
                $table->id();
                $table->string('component')->index();
                $table->string('status')->index();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->text('message')->nullable();
                $table->timestamp('checked_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('feature_flags')) {
            Schema::create('feature_flags', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->boolean('enabled')->default(false);
                $table->string('scope')->default('platform')->index();
                $table->text('description')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('maintenance_windows')) {
            Schema::create('maintenance_windows', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->text('reason')->nullable();
                $table->string('status')->default('planned')->index();
                $table->timestamp('starts_at')->index();
                $table->timestamp('ends_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('launch_readiness_checks')) {
            Schema::create('launch_readiness_checks', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('title');
                $table->string('status')->default('not_started')->index();
                $table->string('owner')->nullable();
                $table->text('evidence')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('blocking')->default(true);
                $table->timestamp('verified_at')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('launch_approvals')) {
            Schema::create('launch_approvals', function (Blueprint $table): void {
                $table->id();
                $table->string('environment')->index();
                $table->string('status')->default('pending')->index();
                $table->text('notes')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['launch_approvals', 'launch_readiness_checks', 'maintenance_windows', 'feature_flags', 'system_health_checks', 'deployment_releases'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
