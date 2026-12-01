<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('advertising_provider_definitions', function (Blueprint $table): void {
            $table->id(); $table->string('slug')->unique(); $table->string('name');
            $table->string('status')->default('configuration_required');
            $table->json('capabilities')->nullable(); $table->json('supported_mutations')->nullable();
            $table->string('api_version')->nullable(); $table->text('documentation_url')->nullable();
            $table->timestamps();
        });
        Schema::create('advertising_accounts', function (Blueprint $table): void {
            $table->id(); $table->foreignId('provider_definition_id')->constrained('advertising_provider_definitions')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('external_account_id')->nullable(); $table->string('name');
            $table->string('currency', 3)->default('USD'); $table->string('timezone', 80)->nullable();
            $table->string('status')->default('configuration_required'); $table->json('permissions')->nullable();
            $table->timestamp('last_synced_at')->nullable(); $table->text('last_error')->nullable(); $table->timestamps();
            $table->unique(['provider_definition_id', 'client_id', 'external_account_id'], 'advertising_account_identity');
        });
        Schema::create('advertising_campaign_drafts', function (Blueprint $table): void {
            $table->id(); $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->foreignId('advertising_account_id')->constrained('advertising_accounts')->cascadeOnDelete();
            $table->string('status')->default('draft')->index(); $table->string('objective')->nullable();
            $table->json('configuration')->nullable(); $table->string('idempotency_key')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable(); $table->string('provider_campaign_id')->nullable();
            $table->text('last_error')->nullable(); $table->timestamps();
        });
        Schema::create('advertising_budget_reservations', function (Blueprint $table): void {
            $table->id(); $table->foreignId('advertising_account_id')->constrained('advertising_accounts')->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained('marketing_campaigns')->cascadeOnDelete();
            $table->decimal('amount', 14, 2); $table->string('currency', 3); $table->string('status')->default('reserved');
            $table->string('idempotency_key')->unique(); $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('advertising_sync_runs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('advertising_account_id')->constrained('advertising_accounts')->cascadeOnDelete();
            $table->string('status')->default('configuration_required'); $table->unsignedInteger('records_synced')->default(0);
            $table->text('error')->nullable(); $table->timestamp('started_at')->nullable(); $table->timestamp('finished_at')->nullable(); $table->timestamps();
        });
        DB::table('advertising_provider_definitions')->insert(collect([
            ['slug' => 'google-ads', 'name' => 'Google Ads'], ['slug' => 'meta-ads', 'name' => 'Meta Ads'],
            ['slug' => 'tiktok-ads', 'name' => 'TikTok Ads'], ['slug' => 'linkedin-ads', 'name' => 'LinkedIn Ads'],
            ['slug' => 'microsoft-ads', 'name' => 'Microsoft Advertising'], ['slug' => 'pinterest-ads', 'name' => 'Pinterest Ads'],
        ])->map(fn (array $provider): array => $provider + ['status' => 'configuration_required', 'capabilities' => json_encode([]), 'supported_mutations' => json_encode([]), 'created_at' => now(), 'updated_at' => now()])->all());
    }

    public function down(): void
    {
        foreach (['advertising_sync_runs', 'advertising_budget_reservations', 'advertising_campaign_drafts', 'advertising_accounts', 'advertising_provider_definitions'] as $table) Schema::dropIfExists($table);
    }
};
