<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('client_memberships')) return;

        Schema::table('client_memberships', function (Blueprint $table): void {
            if (! Schema::hasColumn('client_memberships', 'invited_by')) $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('client_memberships', 'activated_by')) $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('client_memberships', 'activated_at')) $table->timestamp('activated_at')->nullable();
            if (! Schema::hasColumn('client_memberships', 'suspended_at')) $table->timestamp('suspended_at')->nullable();
            if (! Schema::hasColumn('client_memberships', 'revoked_at')) $table->timestamp('revoked_at')->nullable();
        });

        if (! Schema::hasTable('client_membership_status_histories')) {
            Schema::create('client_membership_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_membership_id')->constrained('client_memberships')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['client_membership_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_membership_status_histories');
        if (Schema::hasTable('client_memberships')) {
            Schema::table('client_memberships', function (Blueprint $table): void {
                foreach (['invited_by', 'activated_by', 'activated_at', 'suspended_at', 'revoked_at'] as $column) {
                    if (Schema::hasColumn('client_memberships', $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
