<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seo_website_properties', function (Blueprint $table): void {
            $table->id(); $table->foreignId('seo_project_id')->constrained('seo_projects')->cascadeOnDelete();
            $table->string('name'); $table->text('url'); $table->string('property_type')->default('domain');
            $table->string('website_type')->nullable(); $table->string('cms_type')->nullable(); $table->string('default_language', 10)->nullable();
            $table->json('supported_languages')->nullable(); $table->string('ownership_status')->default('unverified');
            $table->string('verification_method')->nullable(); $table->timestamp('verified_at')->nullable();
            $table->json('sitemap_urls')->nullable(); $table->string('crawl_scope')->default('same_origin');
            $table->string('status')->default('active'); $table->timestamps();
            $table->unique(['seo_project_id', 'url']);
        });
        Schema::create('seo_provider_connections', function (Blueprint $table): void {
            $table->id(); $table->foreignId('seo_project_id')->nullable()->constrained('seo_projects')->nullOnDelete();
            $table->string('provider'); $table->string('account_ref')->nullable(); $table->string('property_ref')->nullable();
            $table->string('status')->default('configuration_required'); $table->json('granted_scopes')->nullable();
            $table->timestamp('last_synced_at')->nullable(); $table->text('last_error')->nullable(); $table->timestamps();
            $table->unique(['seo_project_id', 'provider', 'property_ref'], 'seo_provider_connection_identity');
        });
        Schema::create('seo_crawl_runs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('seo_website_property_id')->constrained('seo_website_properties')->cascadeOnDelete();
            $table->string('mode')->default('full'); $table->string('status')->default('configuration_required');
            $table->unsignedInteger('max_pages')->default(100); $table->unsignedInteger('max_depth')->default(5);
            $table->unsignedInteger('discovered_urls')->default(0); $table->unsignedInteger('crawled_urls')->default(0); $table->unsignedInteger('skipped_urls')->default(0); $table->unsignedInteger('failed_urls')->default(0);
            $table->timestamp('started_at')->nullable(); $table->timestamp('completed_at')->nullable(); $table->text('error')->nullable(); $table->timestamps();
        });
        Schema::create('seo_content_briefs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('seo_project_id')->constrained('seo_projects')->cascadeOnDelete();
            $table->string('title'); $table->string('status')->default('draft'); $table->string('primary_keyword')->nullable();
            $table->json('supporting_keywords')->nullable(); $table->string('search_intent')->nullable(); $table->text('audience')->nullable();
            $table->json('outline')->nullable(); $table->text('notes')->nullable(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        if (Schema::hasTable('seo_audit_issues')) {
            Schema::table('seo_audit_issues', function (Blueprint $table): void {
                $table->text('evidence')->nullable(); $table->text('resolution_notes')->nullable(); $table->string('rule_version')->nullable(); $table->timestamp('last_detected_at')->nullable();
            });
        }
        DB::table('seo_provider_connections')->insert(collect(['google_search_console', 'google_analytics', 'pagespeed_insights', 'chrome_ux_report', 'google_business_profile', 'youtube_data', 'youtube_analytics', 'bing_webmaster'])->map(fn (string $provider): array => ['provider' => $provider, 'status' => 'configuration_required', 'created_at' => now(), 'updated_at' => now()])->all());
    }

    public function down(): void
    {
        if (Schema::hasTable('seo_audit_issues')) Schema::table('seo_audit_issues', fn (Blueprint $table) => $table->dropColumn(['evidence', 'resolution_notes', 'rule_version', 'last_detected_at']));
        foreach (['seo_content_briefs', 'seo_crawl_runs', 'seo_provider_connections', 'seo_website_properties'] as $table) Schema::dropIfExists($table);
    }
};
