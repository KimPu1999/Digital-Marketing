<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_domains')) {
            foreach (['domain_type' => ['string', 'platform_subdomain'], 'normalized_domain' => ['string', null], 'ownership_status' => ['string', 'pending'], 'routing_status' => ['string', 'pending'], 'is_primary' => ['boolean', false], 'configuration_version' => ['unsignedInteger', 1], 'disconnected_at' => ['timestamp', null], 'last_checked_at' => ['timestamp', null], 'failure_reason' => ['text', null]] as $column => [$type, $default]) {
                if (Schema::hasColumn('tenant_domains', $column)) continue;
                Schema::table('tenant_domains', function (Blueprint $table) use ($column, $type, $default): void {
                    $definition = $table->{$type}($column)->nullable();
                    if ($default !== null) $definition->default($default);
                });
            }
            Schema::table('tenant_domains', function (Blueprint $table): void {
                $table->index(['domain_type', 'status']);
                $table->index(['ownership_status', 'routing_status']);
            });
        }

        if (! Schema::hasTable('domain_verification_challenges')) {
            Schema::create('domain_verification_challenges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_domain_id')->constrained('tenant_domains')->cascadeOnDelete();
                $table->string('challenge_hash', 64);
                $table->string('record_name');
                $table->string('record_type', 8)->default('TXT');
                $table->timestamp('expires_at')->index();
                $table->timestamp('verified_at')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamps();
                $table->index(['tenant_domain_id', 'expires_at']);
            });
        }

        if (! Schema::hasTable('domain_lifecycle_events')) {
            Schema::create('domain_lifecycle_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_domain_id')->constrained('tenant_domains')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_type')->index();
                $table->string('from_status')->nullable();
                $table->string('to_status')->nullable();
                $table->unsignedInteger('configuration_version')->default(1);
                $table->json('evidence')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_lifecycle_events');
        Schema::dropIfExists('domain_verification_challenges');
        foreach (['failure_reason', 'last_checked_at', 'disconnected_at', 'configuration_version', 'is_primary', 'routing_status', 'ownership_status', 'normalized_domain', 'domain_type'] as $column) {
            if (Schema::hasColumn('tenant_domains', $column)) Schema::table('tenant_domains', fn (Blueprint $table) => $table->dropColumn($column));
        }
    }
};
