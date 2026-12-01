<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_vendors')) return;

        Schema::table('finance_vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('finance_vendors', 'reference')) $table->string('reference', 40)->nullable()->unique()->after('id');
            if (! Schema::hasColumn('finance_vendors', 'legal_name')) $table->string('legal_name', 180)->nullable()->after('name');
            if (! Schema::hasColumn('finance_vendors', 'category')) $table->string('category', 80)->nullable()->index()->after('legal_name');
            if (! Schema::hasColumn('finance_vendors', 'tax_registration')) $table->string('tax_registration', 120)->nullable()->after('category');
            if (! Schema::hasColumn('finance_vendors', 'payment_terms_days')) $table->unsignedSmallInteger('payment_terms_days')->default(30)->after('currency');
            if (! Schema::hasColumn('finance_vendors', 'delivery_terms')) $table->string('delivery_terms', 160)->nullable()->after('payment_terms_days');
            if (! Schema::hasColumn('finance_vendors', 'capabilities')) $table->json('capabilities')->nullable()->after('delivery_terms');
            if (! Schema::hasColumn('finance_vendors', 'onboarding_status')) $table->string('onboarding_status', 32)->default('draft')->index()->after('status');
            if (! Schema::hasColumn('finance_vendors', 'verification_notes')) $table->text('verification_notes')->nullable()->after('onboarding_status');
            if (! Schema::hasColumn('finance_vendors', 'verified_at')) $table->dateTime('verified_at')->nullable()->after('verification_notes');
            if (! Schema::hasColumn('finance_vendors', 'verified_by')) $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->after('verified_at');
            if (! Schema::hasColumn('finance_vendors', 'suspended_at')) $table->dateTime('suspended_at')->nullable()->after('verified_by');
            if (! Schema::hasColumn('finance_vendors', 'archived_at')) $table->dateTime('archived_at')->nullable()->after('suspended_at');
        });

        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void {}
};
