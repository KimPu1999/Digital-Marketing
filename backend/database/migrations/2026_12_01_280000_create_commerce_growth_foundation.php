<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('commerce_provider_definitions', function (Blueprint $table): void {
            $table->id(); $table->string('slug')->unique(); $table->string('name'); $table->string('status')->default('configuration_required');
            $table->string('api_version')->nullable(); $table->string('authentication_method')->nullable(); $table->json('capabilities')->nullable();
            $table->json('required_permissions')->nullable(); $table->text('official_source_url')->nullable(); $table->date('verified_on')->nullable(); $table->timestamps();
        });
        Schema::create('commerce_stores', function (Blueprint $table): void {
            $table->id(); $table->foreignId('provider_definition_id')->constrained('commerce_provider_definitions')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->string('name'); $table->text('store_url')->nullable();
            $table->string('external_store_id')->nullable(); $table->string('currency', 3)->default('USD'); $table->string('timezone', 80)->nullable();
            $table->string('status')->default('verification_required'); $table->json('permissions')->nullable(); $table->timestamp('last_synced_at')->nullable(); $table->text('last_error')->nullable(); $table->timestamps();
            $table->unique(['provider_definition_id', 'client_id', 'external_store_id'], 'commerce_store_identity');
        });
        Schema::create('commerce_sync_runs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('commerce_store_id')->constrained('commerce_stores')->cascadeOnDelete(); $table->string('resource')->default('catalog');
            $table->string('status')->default('configuration_required'); $table->unsignedInteger('processed')->default(0); $table->unsignedInteger('created_records')->default(0); $table->unsignedInteger('updated_records')->default(0); $table->unsignedInteger('failed_records')->default(0); $table->text('error')->nullable(); $table->timestamp('started_at')->nullable(); $table->timestamp('finished_at')->nullable(); $table->timestamps();
        });
        Schema::create('commerce_product_observations', function (Blueprint $table): void {
            $table->id(); $table->foreignId('commerce_store_id')->constrained('commerce_stores')->cascadeOnDelete(); $table->string('external_product_id'); $table->string('sku')->nullable();
            $table->string('title'); $table->text('description')->nullable(); $table->string('category')->nullable(); $table->string('currency', 3)->nullable(); $table->decimal('price', 14, 2)->nullable(); $table->string('availability')->nullable();
            $table->string('status')->default('unverified'); $table->string('source')->default('provider'); $table->timestamp('observed_at')->nullable(); $table->json('payload_metadata')->nullable(); $table->timestamps(); $table->unique(['commerce_store_id', 'external_product_id']);
        });
        Schema::create('commerce_loyalty_programs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete(); $table->string('name'); $table->string('status')->default('draft'); $table->string('points_currency')->default('points'); $table->decimal('redemption_value', 12, 4)->default(0); $table->string('approval_status')->default('not_submitted'); $table->timestamps();
        });
        Schema::create('commerce_points_ledger', function (Blueprint $table): void {
            $table->id(); $table->foreignId('loyalty_program_id')->constrained('commerce_loyalty_programs')->cascadeOnDelete(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('customer_reference'); $table->integer('points'); $table->string('entry_type'); $table->string('status')->default('pending'); $table->string('idempotency_key')->unique(); $table->text('reason')->nullable(); $table->json('metadata')->nullable(); $table->timestamps();
        });
        Schema::create('commerce_promotion_drafts', function (Blueprint $table): void {
            $table->id(); $table->foreignId('commerce_store_id')->nullable()->constrained('commerce_stores')->nullOnDelete(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name'); $table->string('promotion_type'); $table->json('rules')->nullable(); $table->string('status')->default('draft'); $table->string('approval_status')->default('not_submitted'); $table->string('external_reference')->nullable(); $table->timestamps();
        });
        DB::table('commerce_provider_definitions')->insert(collect([
            ['slug' => 'shopify', 'name' => 'Shopify', 'authentication_method' => 'oauth'], ['slug' => 'woocommerce', 'name' => 'WooCommerce', 'authentication_method' => 'api_credentials'], ['slug' => 'internal_marketplace', 'name' => 'Internal marketplace', 'authentication_method' => 'internal'], ['slug' => 'custom_api', 'name' => 'Custom commerce API', 'authentication_method' => 'configuration'], ['slug' => 'csv_import', 'name' => 'Approved CSV import', 'authentication_method' => 'manual'],
        ])->map(fn (array $provider): array => $provider + ['status' => 'configuration_required', 'capabilities' => json_encode([]), 'required_permissions' => json_encode([]), 'created_at' => now(), 'updated_at' => now()])->all());
    }

    public function down(): void { foreach (['commerce_promotion_drafts', 'commerce_points_ledger', 'commerce_loyalty_programs', 'commerce_product_observations', 'commerce_sync_runs', 'commerce_stores', 'commerce_provider_definitions'] as $table) Schema::dropIfExists($table); }
};
