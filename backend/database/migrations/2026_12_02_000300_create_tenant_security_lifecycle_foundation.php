<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients') && ! Schema::hasColumn('clients', 'lifecycle_version')) {
            Schema::table('clients', function (Blueprint $table): void { $table->unsignedInteger('lifecycle_version')->default(1)->after('status'); });
        }
        if (! Schema::hasTable('tenant_lifecycle_events')) {
            Schema::create('tenant_lifecycle_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->string('reason_category')->nullable();
                $table->text('reason');
                $table->unsignedInteger('lifecycle_version');
                $table->json('impact_snapshot')->nullable();
                $table->timestamp('effective_at')->index();
                $table->timestamps();
                $table->index(['client_id', 'effective_at']);
            });
        }
        if (! Schema::hasTable('trusted_devices')) {
            Schema::create('trusted_devices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('device_token_hash', 64)->unique();
                $table->string('label')->nullable();
                $table->string('user_agent')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamp('revoked_at')->nullable()->index();
                $table->timestamps();
                $table->index(['user_id', 'revoked_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');
        Schema::dropIfExists('tenant_lifecycle_events');
        if (Schema::hasColumn('clients', 'lifecycle_version')) Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('lifecycle_version'));
    }
};
