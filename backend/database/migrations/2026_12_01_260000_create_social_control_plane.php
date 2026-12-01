<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('social_provider_definitions', function (Blueprint $table): void {
            $table->id(); $table->string('slug')->unique(); $table->string('name'); $table->string('api_version')->nullable();
            $table->string('status')->default('configuration_required'); $table->json('capabilities')->nullable();
            $table->json('required_permissions')->nullable(); $table->text('official_source_url')->nullable();
            $table->date('verified_on')->nullable(); $table->timestamps();
        });
        Schema::create('social_sync_runs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('resource')->default('account'); $table->string('status')->default('configuration_required');
            $table->unsignedInteger('records_processed')->default(0); $table->unsignedInteger('records_created')->default(0); $table->unsignedInteger('records_updated')->default(0);
            $table->text('error')->nullable(); $table->timestamp('started_at')->nullable(); $table->timestamp('finished_at')->nullable(); $table->timestamps();
        });
        Schema::create('social_mentions', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('provider'); $table->string('external_mention_id'); $table->string('author_name')->nullable();
            $table->text('content')->nullable(); $table->text('source_url')->nullable(); $table->string('sentiment')->default('unclassified');
            $table->string('status')->default('unreviewed'); $table->timestamp('occurred_at')->nullable(); $table->timestamp('classified_at')->nullable(); $table->json('metadata')->nullable(); $table->timestamps();
            $table->unique(['provider', 'external_mention_id']);
        });
        Schema::create('social_influencers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name'); $table->string('status')->default('prospect'); $table->json('platform_profiles')->nullable();
            $table->string('contact_email')->nullable(); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::table('social_posts', function (Blueprint $table): void {
            $table->string('approval_status')->default('not_submitted'); $table->timestamp('submitted_at')->nullable();
            $table->string('provider_post_id')->nullable(); $table->string('provider_status')->nullable(); $table->text('publication_error')->nullable();
        });
        DB::table('social_provider_definitions')->insert(collect([
            ['slug' => 'facebook', 'name' => 'Facebook'], ['slug' => 'instagram', 'name' => 'Instagram'], ['slug' => 'youtube', 'name' => 'YouTube'],
            ['slug' => 'tiktok', 'name' => 'TikTok'], ['slug' => 'linkedin', 'name' => 'LinkedIn'], ['slug' => 'x', 'name' => 'X'],
            ['slug' => 'pinterest', 'name' => 'Pinterest'], ['slug' => 'threads', 'name' => 'Threads'], ['slug' => 'telegram', 'name' => 'Telegram'], ['slug' => 'line', 'name' => 'LINE'],
        ])->map(fn (array $provider): array => $provider + ['status' => 'configuration_required', 'capabilities' => json_encode([]), 'required_permissions' => json_encode([]), 'created_at' => now(), 'updated_at' => now()])->all());
    }

    public function down(): void
    {
        Schema::table('social_posts', fn (Blueprint $table) => $table->dropColumn(['approval_status', 'submitted_at', 'provider_post_id', 'provider_status', 'publication_error']));
        foreach (['social_influencers', 'social_mentions', 'social_sync_runs', 'social_provider_definitions'] as $table) Schema::dropIfExists($table);
    }
};
