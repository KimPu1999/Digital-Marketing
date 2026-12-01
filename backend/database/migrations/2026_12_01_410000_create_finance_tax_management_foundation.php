<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_tax_jurisdictions')) {
            Schema::create('finance_tax_jurisdictions', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 180);
                $table->char('country_code', 2)->nullable();
                $table->string('tax_authority', 180)->nullable();
                $table->string('status', 30)->default('draft')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_tax_registrations')) {
            Schema::create('finance_tax_registrations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('jurisdiction_id')->constrained('finance_tax_jurisdictions')->cascadeOnDelete();
                $table->string('legal_entity_reference', 180);
                $table->string('registration_reference', 180);
                $table->string('category', 80);
                $table->char('reporting_currency', 3);
                $table->string('filing_frequency', 40)->nullable();
                $table->string('taxpayer_classification', 120)->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('verification_status', 40)->default('pending')->index();
                $table->string('supporting_document_reference', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['jurisdiction_id', 'legal_entity_reference', 'registration_reference'], 'finance_tax_registration_unique');
                $table->index(['legal_entity_reference', 'category', 'verification_status']);
            });
        }

        if (! Schema::hasTable('finance_tax_codes')) {
            Schema::create('finance_tax_codes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('jurisdiction_id')->constrained('finance_tax_jurisdictions')->cascadeOnDelete();
                $table->string('code', 60)->unique();
                $table->string('name', 180);
                $table->string('category', 80);
                $table->string('calculation_method', 40);
                $table->string('taxable_base', 80)->default('line_total');
                $table->string('treatment', 40)->default('taxable');
                $table->string('recoverability_policy', 60)->default('not_applicable');
                $table->string('rounding_policy', 40)->default('half_up');
                $table->foreignId('accounting_account_id')->nullable()->constrained('finance_accounting_accounts')->nullOnDelete();
                $table->string('supporting_policy_reference', 255)->nullable();
                $table->string('status', 30)->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['jurisdiction_id', 'category', 'status']);
            });
        }

        if (! Schema::hasTable('finance_tax_code_versions')) {
            Schema::create('finance_tax_code_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tax_code_id')->constrained('finance_tax_codes')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->decimal('rate', 12, 8)->nullable();
                $table->decimal('fixed_amount', 20, 8)->nullable();
                $table->json('bracket_structure')->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_inclusive')->default(false);
                $table->string('status', 30)->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->timestamps();
                $table->unique(['tax_code_id', 'version'], 'finance_tax_code_version_unique');
                $table->index(['tax_code_id', 'effective_from', 'effective_to']);
            });
        }

        if (! Schema::hasTable('finance_tax_transactions')) {
            Schema::create('finance_tax_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('registration_id')->nullable()->constrained('finance_tax_registrations')->nullOnDelete();
                $table->foreignId('tax_code_version_id')->constrained('finance_tax_code_versions')->restrictOnDelete();
                $table->string('category', 80);
                $table->string('direction', 30);
                $table->string('source_type', 180)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('source_reference', 180)->nullable();
                $table->char('currency', 3);
                $table->decimal('taxable_amount', 20, 2);
                $table->decimal('tax_amount', 20, 2);
                $table->decimal('recoverable_amount', 20, 2)->default(0);
                $table->decimal('nonrecoverable_amount', 20, 2)->default(0);
                $table->timestamp('recognized_at');
                $table->string('status', 30)->default('recognized')->index();
                $table->json('calculation_snapshot');
                $table->string('idempotency_key', 180)->nullable()->unique();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['source_type', 'source_id']);
                $table->index(['category', 'direction', 'recognized_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_tax_transactions');
        Schema::dropIfExists('finance_tax_code_versions');
        Schema::dropIfExists('finance_tax_codes');
        Schema::dropIfExists('finance_tax_registrations');
        Schema::dropIfExists('finance_tax_jurisdictions');
    }
};
