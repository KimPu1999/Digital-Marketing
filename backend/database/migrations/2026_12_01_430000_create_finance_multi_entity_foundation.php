<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_legal_entities')) {
            Schema::create('finance_legal_entities', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->string('registered_name');
                $table->string('trading_name')->nullable();
                $table->string('registration_reference')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->string('jurisdiction')->nullable();
                $table->text('registered_address')->nullable();
                $table->char('functional_currency', 3);
                $table->char('reporting_currency', 3)->nullable();
                $table->string('fiscal_calendar')->default('calendar_year');
                $table->string('accounting_framework')->default('management_reporting');
                $table->string('status')->default('draft')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['status', 'country_code']);
            });
        }

        if (! Schema::hasTable('finance_entity_memberships')) {
            Schema::create('finance_entity_memberships', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('entity_id')->constrained('finance_legal_entities')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role')->default('viewer');
                $table->string('status')->default('active')->index();
                $table->timestamps();
                $table->unique(['entity_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('finance_ownership_relationships')) {
            Schema::create('finance_ownership_relationships', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('parent_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->foreignId('investee_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->string('relationship_type')->default('subsidiary');
                $table->decimal('ownership_percentage', 7, 4)->nullable();
                $table->decimal('voting_percentage', 7, 4)->nullable();
                $table->string('control_assessment')->nullable();
                $table->date('acquisition_date')->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status')->default('draft')->index();
                $table->json('evidence')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['parent_entity_id', 'effective_from', 'effective_to']);
                $table->index(['investee_entity_id', 'status']);
            });
        }

        if (! Schema::hasTable('finance_reporting_groups')) {
            Schema::create('finance_reporting_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->string('name');
                $table->char('reporting_currency', 3);
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_reporting_group_entities')) {
            Schema::create('finance_reporting_group_entities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reporting_group_id')->constrained('finance_reporting_groups')->cascadeOnDelete();
                $table->foreignId('entity_id')->constrained('finance_legal_entities')->cascadeOnDelete();
                $table->string('consolidation_method')->default('full');
                $table->decimal('ownership_percentage', 7, 4)->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status')->default('active')->index();
                $table->timestamps();
                $table->unique(['reporting_group_id', 'entity_id', 'effective_from'], 'finance_group_entity_version_unique');
            });
        }

        if (! Schema::hasTable('finance_group_accounts')) {
            Schema::create('finance_group_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reporting_group_id')->constrained('finance_reporting_groups')->cascadeOnDelete();
                $table->string('code');
                $table->string('name');
                $table->string('account_class');
                $table->string('statement_section')->nullable();
                $table->boolean('elimination_eligible')->default(false);
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->date('effective_from')->nullable();
                $table->timestamps();
                $table->unique(['reporting_group_id', 'code', 'version'], 'finance_group_account_version_unique');
            });
        }

        if (! Schema::hasTable('finance_group_account_mappings')) {
            Schema::create('finance_group_account_mappings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reporting_group_id')->constrained('finance_reporting_groups')->cascadeOnDelete();
                $table->foreignId('entity_id')->constrained('finance_legal_entities')->cascadeOnDelete();
                $table->foreignId('accounting_book_id')->nullable()->constrained('finance_accounting_books')->nullOnDelete();
                $table->foreignId('source_account_id')->constrained('finance_accounting_accounts')->restrictOnDelete();
                $table->foreignId('group_account_id')->constrained('finance_group_accounts')->restrictOnDelete();
                $table->string('mapping_rule')->default('direct');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['reporting_group_id', 'entity_id', 'status']);
            });
        }

        if (! Schema::hasTable('finance_intercompany_agreements')) {
            Schema::create('finance_intercompany_agreements', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('provider_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->foreignId('recipient_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->string('agreement_type');
                $table->text('service_description')->nullable();
                $table->string('pricing_methodology')->nullable();
                $table->char('currency', 3);
                $table->string('billing_terms')->nullable();
                $table->string('settlement_terms')->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status')->default('draft')->index();
                $table->json('review_flags')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['provider_entity_id', 'recipient_entity_id', 'status']);
            });
        }

        if (! Schema::hasTable('finance_intercompany_transactions')) {
            Schema::create('finance_intercompany_transactions', function (Blueprint $table): void {
                $table->id();
                $table->string('transaction_identifier')->unique();
                $table->foreignId('source_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->foreignId('counterparty_entity_id')->constrained('finance_legal_entities')->restrictOnDelete();
                $table->foreignId('agreement_id')->nullable()->constrained('finance_intercompany_agreements')->nullOnDelete();
                $table->string('transaction_type');
                $table->char('currency', 3);
                $table->decimal('amount', 18, 2);
                $table->date('accounting_date');
                $table->string('source_document_reference')->nullable();
                $table->string('reciprocal_reference')->nullable();
                $table->string('tax_treatment')->nullable();
                $table->string('status')->default('draft')->index();
                $table->string('reconciliation_status')->default('unmatched')->index();
                $table->string('idempotency_key')->unique();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['source_entity_id', 'counterparty_entity_id', 'accounting_date']);
            });
        }

        if (Schema::hasTable('finance_accounting_books') && ! Schema::hasColumn('finance_accounting_books', 'entity_id')) {
            Schema::table('finance_accounting_books', function (Blueprint $table): void {
                $table->foreignId('entity_id')->nullable()->after('legal_entity')->constrained('finance_legal_entities')->nullOnDelete();
                $table->index(['entity_id', 'status']);
            });
        }

        if (Schema::hasTable('finance_exchange_rates')) {
            Schema::table('finance_exchange_rates', function (Blueprint $table): void {
                if (! Schema::hasColumn('finance_exchange_rates', 'rate_type')) $table->string('rate_type')->default('transaction_date')->after('source');
                if (! Schema::hasColumn('finance_exchange_rates', 'provider_reference')) $table->string('provider_reference')->nullable()->after('rate_type');
                if (! Schema::hasColumn('finance_exchange_rates', 'approval_status')) $table->string('approval_status')->default('approved')->after('provider_reference')->index();
                if (! Schema::hasColumn('finance_exchange_rates', 'approved_by')) $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
                if (! Schema::hasColumn('finance_exchange_rates', 'approved_at')) $table->timestamp('approved_at')->nullable()->after('approved_by');
                if (! Schema::hasColumn('finance_exchange_rates', 'version')) $table->unsignedInteger('version')->default(1)->after('approved_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('finance_exchange_rates')) {
            Schema::table('finance_exchange_rates', function (Blueprint $table): void {
                foreach (['approved_by', 'rate_type', 'provider_reference', 'approval_status', 'approved_at', 'version'] as $column) {
                    if (Schema::hasColumn('finance_exchange_rates', $column)) $table->dropColumn($column);
                }
            });
        }
        if (Schema::hasTable('finance_accounting_books') && Schema::hasColumn('finance_accounting_books', 'entity_id')) Schema::table('finance_accounting_books', fn (Blueprint $table) => $table->dropConstrainedForeignId('entity_id'));
        Schema::dropIfExists('finance_intercompany_transactions');
        Schema::dropIfExists('finance_intercompany_agreements');
        Schema::dropIfExists('finance_group_account_mappings');
        Schema::dropIfExists('finance_group_accounts');
        Schema::dropIfExists('finance_reporting_group_entities');
        Schema::dropIfExists('finance_reporting_groups');
        Schema::dropIfExists('finance_ownership_relationships');
        Schema::dropIfExists('finance_entity_memberships');
        Schema::dropIfExists('finance_legal_entities');
    }
};
