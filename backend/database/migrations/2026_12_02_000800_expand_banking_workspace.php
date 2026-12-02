<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('finance_bank_accounts')) {
            Schema::table('finance_bank_accounts', function (Blueprint $table): void {
                if (! Schema::hasColumn('finance_bank_accounts', 'verification_status')) $table->string('verification_status', 32)->default('pending_verification')->index();
                if (! Schema::hasColumn('finance_bank_accounts', 'connection_status')) $table->string('connection_status', 32)->default('manual')->index();
                if (! Schema::hasColumn('finance_bank_accounts', 'country')) $table->string('country', 2)->nullable();
                if (! Schema::hasColumn('finance_bank_accounts', 'branch_name')) $table->string('branch_name', 160)->nullable();
                if (! Schema::hasColumn('finance_bank_accounts', 'description')) $table->text('description')->nullable();
                if (! Schema::hasColumn('finance_bank_accounts', 'financial_owner_type')) $table->string('financial_owner_type', 32)->default('platform');
                if (! Schema::hasColumn('finance_bank_accounts', 'financial_owner_id')) $table->unsignedBigInteger('financial_owner_id')->nullable()->index();
                if (! Schema::hasColumn('finance_bank_accounts', 'last_verified_at')) $table->timestamp('last_verified_at')->nullable();
                if (! Schema::hasColumn('finance_bank_accounts', 'verification_reference')) $table->string('verification_reference', 160)->nullable();
            });
        }

        if (! Schema::hasTable('finance_bank_institutions')) Schema::create('finance_bank_institutions', function (Blueprint $table): void {
            $table->id(); $table->string('name', 160); $table->string('short_name', 80)->nullable(); $table->char('country', 2)->nullable(); $table->string('institution_code', 80)->nullable(); $table->string('swift_bic', 40)->nullable(); $table->json('supported_account_types')->nullable(); $table->string('status', 24)->default('active')->index(); $table->timestamps();
            $table->unique(['name', 'country']);
        });
        if (! Schema::hasTable('finance_bank_statement_imports')) Schema::create('finance_bank_statement_imports', function (Blueprint $table): void {
            $table->id(); $table->foreignId('bank_account_id')->constrained('finance_bank_accounts'); $table->string('original_filename', 255); $table->string('file_hash', 64); $table->date('period_start')->nullable(); $table->date('period_end')->nullable(); $table->string('status', 32)->default('preview'); $table->unsignedBigInteger('created_by')->nullable(); $table->text('failure_reason')->nullable(); $table->timestamps(); $table->unique(['bank_account_id', 'file_hash']);
        });
        if (! Schema::hasTable('finance_bank_transactions')) Schema::create('finance_bank_transactions', function (Blueprint $table): void {
            $table->id(); $table->foreignId('bank_account_id')->constrained('finance_bank_accounts'); $table->string('transaction_identifier', 160); $table->date('transaction_date'); $table->date('value_date')->nullable(); $table->text('description')->nullable(); $table->char('currency', 3); $table->decimal('amount', 18, 2); $table->string('direction', 12); $table->string('transaction_type', 40)->default('other'); $table->string('verification_status', 32)->default('unverified'); $table->string('posting_status', 32)->default('not_posted'); $table->string('reconciliation_status', 32)->default('unmatched'); $table->string('source_type', 80)->nullable(); $table->unsignedBigInteger('source_id')->nullable(); $table->string('source_reference', 160)->nullable(); $table->foreignId('statement_import_id')->nullable()->constrained('finance_bank_statement_imports')->nullOnDelete(); $table->timestamps(); $table->unique(['bank_account_id', 'transaction_identifier']); $table->index(['bank_account_id', 'transaction_date', 'reconciliation_status']);
        });
        if (! Schema::hasTable('finance_bank_reconciliations')) Schema::create('finance_bank_reconciliations', function (Blueprint $table): void {
            $table->id(); $table->foreignId('bank_account_id')->constrained('finance_bank_accounts'); $table->date('period_start'); $table->date('period_end'); $table->decimal('statement_closing_balance', 18, 2)->nullable(); $table->decimal('book_balance', 18, 2)->nullable(); $table->decimal('unexplained_difference', 18, 2)->nullable(); $table->string('currency', 3); $table->string('status', 32)->default('draft')->index(); $table->unsignedBigInteger('prepared_by')->nullable(); $table->unsignedBigInteger('approved_by')->nullable(); $table->timestamp('finalized_at')->nullable(); $table->timestamps(); $table->unique(['bank_account_id', 'period_start', 'period_end']);
        });
        if (! Schema::hasTable('finance_internal_transfers')) Schema::create('finance_internal_transfers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('source_bank_account_id')->constrained('finance_bank_accounts'); $table->foreignId('destination_bank_account_id')->constrained('finance_bank_accounts'); $table->char('currency', 3); $table->decimal('amount', 18, 2); $table->decimal('fee', 18, 2)->default(0); $table->string('reference', 160)->unique(); $table->date('requested_date'); $table->string('status', 32)->default('draft')->index(); $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
    }

    public function down(): void {}
};
