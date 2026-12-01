<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('resource_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resource_type')->default('employee');
            $table->string('resource_name')->nullable();
            $table->string('skill')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('planned_hours', 10, 2)->default(0);
            $table->decimal('allocation_percent', 5, 2)->default(0);
            $table->string('status')->default('tentative');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'starts_on', 'ends_on', 'status']);
            $table->index(['project_id', 'status']);
        });

        Schema::create('marketing_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('project_tasks')->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('request_type');
            $table->string('title');
            $table->text('purpose')->nullable();
            $table->string('priority')->default('normal');
            $table->date('requested_date')->nullable();
            $table->decimal('estimated_hours', 10, 2)->nullable();
            $table->string('status')->default('submitted');
            $table->string('approval_status')->default('not_submitted');
            $table->string('idempotency_key')->unique();
            $table->timestamps();
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_requests');
        Schema::dropIfExists('resource_allocations');
    }
};
