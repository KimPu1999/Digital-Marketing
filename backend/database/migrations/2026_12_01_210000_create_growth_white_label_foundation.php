<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_branding')) {
            Schema::create('tenant_branding', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
                $table->string('brand_name')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('dark_logo_path')->nullable();
                $table->string('favicon_path')->nullable();
                $table->string('primary_color', 7)->default('#059669');
                $table->string('secondary_color', 7)->default('#0f172a');
                $table->string('accent_color', 7)->default('#f59e0b');
                $table->string('font_preset')->default('system');
                $table->string('radius_preset')->default('comfortable');
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('branding_versions')) {
            Schema::create('branding_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->json('snapshot');
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['client_id', 'version']);
            });
        }

        if (! Schema::hasTable('tenant_domains')) {
            Schema::create('tenant_domains', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->string('domain')->unique();
                $table->string('status')->default('pending')->index();
                $table->string('verification_token_hash', 64)->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->string('certificate_status')->default('not_configured');
                $table->timestamp('activated_at')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'status']);
            });
        }

        if (! Schema::hasTable('tenant_localization')) {
            Schema::create('tenant_localization', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
                $table->string('language', 10)->default('en');
                $table->string('currency', 3)->default('USD');
                $table->string('timezone')->default('UTC');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('supported_languages')) {
            Schema::create('supported_languages', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name');
                $table->string('native_name')->nullable();
                $table->boolean('enabled')->default(true);
                $table->unsignedInteger('completion_percent')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('translations')) {
            Schema::create('translations', function (Blueprint $table): void {
                $table->id();
                $table->string('language', 10);
                $table->string('namespace')->default('app');
                $table->string('key');
                $table->text('value');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['language', 'namespace', 'key']);
            });
        }

        if (! Schema::hasTable('metered_usage_records')) {
            Schema::create('metered_usage_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('usage_type')->index();
                $table->decimal('quantity', 16, 4)->default(0);
                $table->string('unit', 30)->nullable();
                $table->string('idempotency_key', 120)->unique();
                $table->date('period_start')->index();
                $table->date('period_end')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'usage_type', 'period_start']);
            });
        }

        if (! Schema::hasTable('partners')) {
            Schema::create('partners', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('type')->index();
                $table->string('status')->default('draft')->index();
                $table->string('code')->unique();
                $table->string('country', 2)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('referral_links')) {
            Schema::create('referral_links', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('code')->unique();
                $table->string('status')->default('active')->index();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('referral_events')) {
            Schema::create('referral_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('referral_link_id')->constrained()->cascadeOnDelete();
                $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_type')->index();
                $table->string('status')->default('pending')->index();
                $table->string('idempotency_key', 120)->unique();
                $table->timestamp('occurred_at')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('commission_records')) {
            Schema::create('commission_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->foreignId('referral_event_id')->nullable()->constrained('referral_events')->nullOnDelete();
                $table->decimal('amount', 14, 2)->default(0);
                $table->char('currency', 3)->default('USD');
                $table->string('status')->default('pending')->index();
                $table->decimal('rate', 8, 4)->nullable();
                $table->json('calculation_snapshot')->nullable();
                $table->timestamps();
                $table->unique(['referral_event_id', 'partner_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['commission_records', 'referral_events', 'referral_links', 'partners', 'metered_usage_records', 'translations', 'supported_languages', 'tenant_localization', 'tenant_domains', 'branding_versions', 'tenant_branding'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
