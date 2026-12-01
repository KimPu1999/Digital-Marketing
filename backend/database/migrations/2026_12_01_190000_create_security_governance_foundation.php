<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_api_credentials')) {
            Schema::create('security_api_credentials', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('token_prefix', 16);
                $table->string('token_hash', 64)->unique();
                $table->json('scopes')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('revoked_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('privacy_requests')) {
            Schema::create('privacy_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email')->index();
                $table->string('type')->index();
                $table->string('status')->default('received')->index();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('due_at')->nullable()->index();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('compliance_controls')) {
            Schema::create('compliance_controls', function (Blueprint $table): void {
                $table->id();
                $table->string('framework')->index();
                $table->string('control_key');
                $table->string('title');
                $table->string('status')->default('not_started')->index();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('evidence_required')->default(true);
                $table->text('notes')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamps();
                $table->unique(['framework', 'control_key']);
            });
        }

        if (! Schema::hasTable('compliance_evidence')) {
            Schema::create('compliance_evidence', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('compliance_control_id')->constrained()->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('reference_url')->nullable();
                $table->string('checksum')->nullable();
                $table->string('status')->default('collected')->index();
                $table->timestamp('collected_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_risks')) {
            Schema::create('security_risks', function (Blueprint $table): void {
                $table->id();
                $table->string('title');
                $table->string('category')->index();
                $table->unsignedTinyInteger('likelihood')->default(3);
                $table->unsignedTinyInteger('impact')->default(3);
                $table->unsignedSmallInteger('score')->default(9)->index();
                $table->string('status')->default('open')->index();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('mitigation')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('data_inventory_items')) {
            Schema::create('data_inventory_items', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('system')->nullable();
                $table->string('data_classification')->default('internal')->index();
                $table->string('lawful_basis')->nullable();
                $table->text('processing_purpose')->nullable();
                $table->unsignedInteger('retention_days')->nullable();
                $table->string('status')->default('active')->index();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('disaster_recovery_plans')) {
            Schema::create('disaster_recovery_plans', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('scope')->nullable();
                $table->unsignedInteger('rto_minutes')->nullable();
                $table->unsignedInteger('rpo_minutes')->nullable();
                $table->string('status')->default('draft')->index();
                $table->text('runbook')->nullable();
                $table->timestamp('last_reviewed_at')->nullable();
                $table->timestamp('next_review_at')->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('recovery_drills')) {
            Schema::create('recovery_drills', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('disaster_recovery_plan_id')->constrained()->cascadeOnDelete();
                $table->string('status')->default('planned')->index();
                $table->timestamp('scheduled_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('outcome')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['recovery_drills', 'disaster_recovery_plans', 'data_inventory_items', 'security_risks', 'compliance_evidence', 'compliance_controls', 'privacy_requests', 'security_api_credentials'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
