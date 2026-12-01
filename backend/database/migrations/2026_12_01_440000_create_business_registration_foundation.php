<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('business_registrations')) {
            Schema::create('business_registrations', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->string('business_name');
                $table->string('legal_name')->nullable();
                $table->string('business_type')->default('business');
                $table->string('industry')->nullable();
                $table->string('website')->nullable();
                $table->string('country', 2)->nullable();
                $table->text('address')->nullable();
                $table->string('business_phone')->nullable();
                $table->char('currency', 3)->default('USD');
                $table->string('billing_frequency')->default('monthly');
                $table->decimal('selected_price', 14, 2)->nullable();
                $table->decimal('selected_setup_fee', 14, 2)->default(0);
                $table->unsignedInteger('selected_trial_days')->default(0);
                $table->json('pricing_snapshot')->nullable();
                $table->json('registration_snapshot')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
                $table->index(['package_id', 'status']);
            });
        }

        if (! Schema::hasTable('business_registration_versions')) {
            Schema::create('business_registration_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('business_registration_id')->constrained('business_registrations')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('snapshot');
                $table->timestamps();
                $table->unique(['business_registration_id', 'version']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('business_registration_versions');
        Schema::dropIfExists('business_registrations');
    }
};
