<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('client_memberships')) {
            Schema::create('client_memberships', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('role')->default('viewer');
                $table->string('status')->default('pending')->index();
                $table->timestamp('invited_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
                $table->unique(['client_id', 'user_id']);
                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('client_preferences')) {
            Schema::create('client_preferences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('theme')->default('system');
                $table->string('timezone')->default('Asia/Yangon');
                $table->string('language', 10)->default('en');
                $table->string('preferred_contact_method')->nullable();
                $table->json('notification_preferences')->nullable();
                $table->boolean('onboarding_completed')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('client_approval_requests')) {
            Schema::create('client_approval_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type');
                $table->string('title');
                $table->text('description')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->string('status')->default('pending')->index();
                $table->text('response')->nullable();
                $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'status']);
            });
        }

        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
                $table->string('subject');
                $table->text('description');
                $table->string('category')->default('general');
                $table->string('priority')->default('normal');
                $table->string('status')->default('open')->index();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'status']);
            });
        }

        if (! Schema::hasTable('support_ticket_replies')) {
            Schema::create('support_ticket_replies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->boolean('is_internal')->default(false);
                $table->timestamps();
                $table->index(['ticket_id', 'is_internal']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('client_approval_requests');
        Schema::dropIfExists('client_preferences');
        Schema::dropIfExists('client_memberships');
    }
};
