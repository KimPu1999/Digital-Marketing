<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cdp_data_sources')) Schema::create('cdp_data_sources', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->string('name'); $table->string('source_type')->index(); $table->string('status')->default('configuration_required')->index(); $table->json('allowed_event_types')->nullable(); $table->json('mapping')->nullable(); $table->timestamp('last_synced_at')->nullable(); $table->text('last_error')->nullable(); $table->timestamps();
        });
        if (! Schema::hasTable('customer_profiles')) Schema::create('customer_profiles', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete(); $table->string('customer_type')->default('person'); $table->string('full_name')->nullable(); $table->string('email')->nullable()->index(); $table->string('phone')->nullable()->index(); $table->string('language', 12)->nullable(); $table->string('timezone')->nullable(); $table->string('country', 2)->nullable(); $table->string('status')->default('active')->index(); $table->string('lifecycle_stage')->default('unknown')->index(); $table->string('acquisition_source')->nullable(); $table->json('attributes')->nullable(); $table->json('provenance')->nullable(); $table->timestamp('first_seen_at')->nullable(); $table->timestamp('last_seen_at')->nullable(); $table->timestamps(); $table->index(['client_id', 'lifecycle_stage', 'status']);
        });
        if (! Schema::hasTable('customer_identifiers')) Schema::create('customer_identifiers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('customer_profile_id')->constrained('customer_profiles')->cascadeOnDelete(); $table->string('identifier_type'); $table->string('normalized_value', 320); $table->string('source')->nullable(); $table->boolean('is_verified')->default(false); $table->timestamp('verified_at')->nullable(); $table->timestamps(); $table->unique(['customer_profile_id', 'identifier_type', 'normalized_value']); $table->index(['identifier_type', 'normalized_value']);
        });
        if (! Schema::hasTable('customer_events')) Schema::create('customer_events', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->foreignId('customer_profile_id')->nullable()->constrained('customer_profiles')->nullOnDelete(); $table->foreignId('cdp_data_source_id')->nullable()->constrained('cdp_data_sources')->nullOnDelete(); $table->string('event_id'); $table->string('event_name')->index(); $table->string('source'); $table->string('consent_status')->default('unknown')->index(); $table->timestamp('occurred_at'); $table->json('properties')->nullable(); $table->timestamp('processed_at')->nullable(); $table->timestamps(); $table->unique(['source', 'event_id']); $table->index(['client_id', 'customer_profile_id', 'occurred_at']);
        });
        if (! Schema::hasTable('customer_consents')) Schema::create('customer_consents', function (Blueprint $table): void {
            $table->id(); $table->foreignId('customer_profile_id')->constrained('customer_profiles')->cascadeOnDelete(); $table->string('channel'); $table->string('purpose')->default('marketing'); $table->string('status')->default('unknown')->index(); $table->string('source')->nullable(); $table->timestamp('consented_at')->nullable(); $table->timestamp('withdrawn_at')->nullable(); $table->timestamps(); $table->unique(['customer_profile_id', 'channel', 'purpose']);
        });
        if (! Schema::hasTable('customer_segment_memberships')) Schema::create('customer_segment_memberships', function (Blueprint $table): void {
            $table->id(); $table->foreignId('customer_profile_id')->constrained('customer_profiles')->cascadeOnDelete(); $table->foreignId('crm_segment_id')->constrained('crm_segments')->cascadeOnDelete(); $table->string('reason')->nullable(); $table->timestamp('entered_at')->nullable(); $table->timestamp('exited_at')->nullable(); $table->timestamps(); $table->unique(['customer_profile_id', 'crm_segment_id']);
        });
        if (! Schema::hasTable('omnichannel_messages')) Schema::create('omnichannel_messages', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->foreignId('customer_profile_id')->nullable()->constrained('customer_profiles')->nullOnDelete(); $table->string('channel')->index(); $table->string('direction')->default('outbound'); $table->string('status')->default('draft')->index(); $table->string('provider')->nullable(); $table->string('external_id')->nullable(); $table->string('idempotency_key')->unique(); $table->string('subject')->nullable(); $table->text('content'); $table->json('metadata')->nullable(); $table->timestamp('consent_checked_at')->nullable(); $table->timestamp('sent_at')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['omnichannel_messages', 'customer_segment_memberships', 'customer_consents', 'customer_events', 'customer_identifiers', 'customer_profiles', 'cdp_data_sources'] as $table) Schema::dropIfExists($table);
    }
};
