<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_sessions')) {
            Schema::create('security_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('session_hash', 64)->unique();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_name')->nullable();
                $table->timestamp('last_activity')->nullable()->index();
                $table->timestamp('revoked_at')->nullable()->index();
                $table->timestamps();
                $table->index(['user_id', 'revoked_at']);
            });
        }

        if (! Schema::hasTable('security_login_histories')) {
            Schema::create('security_login_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('email')->nullable()->index();
                $table->string('outcome')->index();
                $table->string('failure_reason')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('event_type')->index();
                $table->string('severity')->default('info')->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_alerts')) {
            Schema::create('security_alerts', function (Blueprint $table): void {
                $table->id();
                $table->string('alert_type')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('severity')->default('medium')->index();
                $table->string('status')->default('open')->index();
                $table->string('source')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_incidents')) {
            Schema::create('security_incidents', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('severity')->default('medium')->index();
                $table->string('status')->default('open')->index();
                $table->text('description')->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamp('detected_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_incident_activities')) {
            Schema::create('security_incident_activities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('security_incident_id')->constrained()->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('activity_type');
                $table->text('body')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_user_invitations')) {
            Schema::create('security_user_invitations', function (Blueprint $table): void {
                $table->id();
                $table->string('email')->index();
                $table->string('name')->nullable();
                $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at')->index();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_mfa_methods')) {
            Schema::create('security_mfa_methods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type')->default('totp');
                $table->string('label')->nullable();
                $table->text('secret_encrypted')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'type']);
            });
        }

        if (! Schema::hasTable('security_mfa_recovery_codes')) {
            Schema::create('security_mfa_recovery_codes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('code_hash', 64)->unique();
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'used_at']);
            });
        }

        if (! Schema::hasTable('security_access_reviews')) {
            Schema::create('security_access_reviews', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('status')->default('open')->index();
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('due_at')->nullable()->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_access_review_items')) {
            Schema::create('security_access_review_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('security_access_review_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('status')->default('pending');
                $table->string('decision')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
                $table->unique(['security_access_review_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('security_assessments')) {
            Schema::create('security_assessments', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('scope')->nullable();
                $table->string('status')->default('planned')->index();
                $table->unsignedInteger('score')->nullable();
                $table->unsignedInteger('findings_count')->default(0);
                $table->text('summary')->nullable();
                $table->timestamp('assessed_at')->nullable();
                $table->timestamp('next_due_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_vulnerability_findings')) {
            Schema::create('security_vulnerability_findings', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('severity')->default('medium')->index();
                $table->string('status')->default('open')->index();
                $table->string('package_or_area')->nullable();
                $table->text('remediation')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('detected_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_backup_records')) {
            Schema::create('security_backup_records', function (Blueprint $table): void {
                $table->id();
                $table->string('provider')->nullable();
                $table->string('status')->default('unknown')->index();
                $table->string('artifact_reference')->nullable();
                $table->string('checksum')->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->text('failure_message')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_restore_verifications')) {
            Schema::create('security_restore_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('security_backup_record_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status')->default('planned')->index();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_settings')) {
            Schema::create('security_settings', function (Blueprint $table): void {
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
        foreach ([
            'security_settings', 'security_restore_verifications', 'security_backup_records', 'security_vulnerability_findings',
            'security_assessments', 'security_access_review_items', 'security_access_reviews', 'security_mfa_recovery_codes',
            'security_mfa_methods', 'security_user_invitations', 'security_incident_activities', 'security_incidents',
            'security_alerts', 'security_events', 'security_login_histories', 'security_sessions',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
