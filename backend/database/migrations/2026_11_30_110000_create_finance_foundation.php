<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('packages', 'pricing_model')) {
            Schema::table('packages', function (Blueprint $table): void {
                $table->string('pricing_model')->default('subscription')->after('description');
                $table->char('currency', 3)->default('USD')->after('price');
                $table->string('billing_frequency')->default('monthly')->after('currency');
                $table->decimal('setup_fee', 14, 2)->default(0)->after('billing_frequency');
                $table->unsignedInteger('display_order')->default(0)->after('is_featured');
                $table->boolean('is_visible')->default(true)->after('display_order');
            });
        }

        if (! Schema::hasColumn('services', 'pricing_model')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->string('pricing_model')->default('custom_quote')->after('description');
                $table->char('currency', 3)->default('USD')->after('pricing_model');
                $table->decimal('base_price', 14, 2)->nullable()->after('currency');
                $table->decimal('hourly_rate', 14, 2)->nullable()->after('base_price');
                $table->decimal('fixed_price', 14, 2)->nullable()->after('hourly_rate');
                $table->decimal('monthly_price', 14, 2)->nullable()->after('fixed_price');
                $table->decimal('annual_price', 14, 2)->nullable()->after('monthly_price');
                $table->decimal('minimum_quantity', 12, 2)->nullable()->after('annual_price');
                $table->date('pricing_effective_from')->nullable()->after('minimum_quantity');
                $table->date('pricing_effective_to')->nullable()->after('pricing_effective_from');
            });
        }

        if (! Schema::hasColumn('crm_quotations', 'issue_date')) {
            Schema::table('crm_quotations', function (Blueprint $table): void {
                $table->date('issue_date')->nullable()->after('valid_until');
                $table->date('expiry_date')->nullable()->after('issue_date');
                $table->string('payment_terms')->nullable()->after('expiry_date');
                $table->text('scope_description')->nullable()->after('payment_terms');
                $table->decimal('tax_amount', 14, 2)->default(0)->after('discount');
                $table->unsignedBigInteger('tax_rate_id')->nullable()->after('tax_amount');
                $table->string('discount_code')->nullable()->after('tax_rate_id');
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->timestamp('sent_at')->nullable()->after('approved_at');
                $table->timestamp('accepted_at')->nullable()->after('sent_at');
                $table->timestamp('rejected_at')->nullable()->after('accepted_at');
                $table->unsignedInteger('version')->default(1)->after('rejected_at');
            });
        }

        $this->createCurrencies();
        $this->createTaxes();
        $this->createPricingTables();
        $this->createCommercialTables();
        $this->createPaymentTables();
        $this->createSubscriptionTables();
        $this->createExpenseTables();
        $this->createReportingTables();
    }

    private function createCurrencies(): void
    {
        if (! Schema::hasTable('finance_currencies')) {
            Schema::create('finance_currencies', function (Blueprint $table): void {
                $table->id();
                $table->char('code', 3)->unique();
                $table->string('name');
                $table->string('symbol', 8);
                $table->unsignedTinyInteger('decimal_precision')->default(2);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->index(['is_active', 'is_default']);
            });
        }

        if (! Schema::hasTable('finance_exchange_rates')) {
            Schema::create('finance_exchange_rates', function (Blueprint $table): void {
                $table->id();
                $table->char('base_currency', 3);
                $table->char('quote_currency', 3);
                $table->decimal('rate', 20, 10);
                $table->date('effective_date');
                $table->string('source')->default('manual');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['base_currency', 'quote_currency', 'effective_date']);
            });
        }
    }

    private function createTaxes(): void
    {
        if (! Schema::hasTable('finance_tax_rates')) {
            Schema::create('finance_tax_rates', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->decimal('rate', 8, 4)->default(0);
                $table->string('jurisdiction')->nullable();
                $table->boolean('is_inclusive')->default(false);
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'effective_from', 'effective_to']);
            });
        }

        if (! Schema::hasTable('finance_discounts')) {
            Schema::create('finance_discounts', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('type')->default('percentage');
                $table->decimal('amount', 14, 4)->default(0);
                $table->char('currency', 3)->nullable();
                $table->decimal('maximum_amount', 14, 2)->nullable();
                $table->decimal('minimum_amount', 14, 2)->nullable();
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('usage_count')->default(0);
                $table->json('eligibility')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'starts_at', 'ends_at']);
            });
        }
    }

    private function createPricingTables(): void
    {
        if (! Schema::hasTable('finance_package_prices')) {
            Schema::create('finance_package_prices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
                $table->char('currency', 3);
                $table->string('billing_frequency')->default('monthly');
                $table->decimal('price', 14, 2);
                $table->decimal('setup_fee', 14, 2)->default(0);
                $table->unsignedInteger('trial_days')->default(0);
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['package_id', 'currency', 'billing_frequency', 'is_active']);
            });
        }

        if (! Schema::hasTable('finance_package_addons')) {
            Schema::create('finance_package_addons', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->char('currency', 3)->default('USD');
                $table->decimal('price', 14, 2);
                $table->string('billing_frequency')->default('one_time');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    private function createCommercialTables(): void
    {
        if (! Schema::hasTable('finance_quotation_versions')) {
            Schema::create('finance_quotation_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('quotation_id')->constrained('crm_quotations')->cascadeOnDelete();
                $table->unsignedInteger('version');
                $table->json('snapshot');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['quotation_id', 'version']);
            });
        }

        if (! Schema::hasTable('finance_contracts')) {
            Schema::create('finance_contracts', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('quotation_id')->nullable()->constrained('crm_quotations')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('status')->default('draft')->index();
                $table->char('currency', 3)->default('USD');
                $table->decimal('approved_amount', 14, 2)->default(0);
                $table->text('scope')->nullable();
                $table->text('terms')->nullable();
                $table->string('payment_terms')->nullable();
                $table->date('starts_at')->nullable();
                $table->date('ends_at')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('accepted_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('finance_orders')) {
            Schema::create('finance_orders', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('quotation_id')->nullable()->constrained('crm_quotations')->nullOnDelete();
                $table->foreignId('contract_id')->nullable()->constrained('finance_contracts')->nullOnDelete();
                $table->string('currency', 3)->default('USD');
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->string('payment_status')->default('pending')->index();
                $table->string('fulfillment_status')->default('pending')->index();
                $table->date('ordered_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_order_items')) {
            Schema::create('finance_order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained('finance_orders')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->string('description');
                $table->decimal('quantity', 12, 4)->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_invoice_sequences')) {
            Schema::create('finance_invoice_sequences', function (Blueprint $table): void {
                $table->id();
                $table->string('document_type')->default('invoice');
                $table->string('prefix');
                $table->unsignedInteger('year');
                $table->unsignedInteger('next_number')->default(1);
                $table->timestamps();
                $table->unique(['document_type', 'prefix', 'year']);
            });
        }

        if (! Schema::hasTable('finance_invoices')) {
            Schema::create('finance_invoices', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('finance_orders')->nullOnDelete();
                $table->foreignId('quotation_id')->nullable()->constrained('crm_quotations')->nullOnDelete();
                $table->foreignId('contract_id')->nullable()->constrained('finance_contracts')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->string('status')->default('draft')->index();
                $table->char('currency', 3)->default('USD');
                $table->date('issue_date')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->decimal('paid_amount', 14, 2)->default(0);
                $table->decimal('credit_amount', 14, 2)->default(0);
                $table->json('billing_snapshot')->nullable();
                $table->text('notes')->nullable();
                $table->text('payment_instructions')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['client_id', 'status', 'due_date']);
            });
        }

        if (! Schema::hasTable('finance_invoice_items')) {
            Schema::create('finance_invoice_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('invoice_id')->constrained('finance_invoices')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->string('description');
                $table->decimal('quantity', 12, 4)->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    private function createPaymentTables(): void
    {
        if (! Schema::hasTable('finance_payment_methods')) {
            Schema::create('finance_payment_methods', function (Blueprint $table): void {
                $table->id();
                $table->string('display_name');
                $table->string('method_type');
                $table->string('provider')->nullable();
                $table->string('bank_name')->nullable();
                $table->string('account_holder')->nullable();
                $table->string('account_number')->nullable();
                $table->text('instructions')->nullable();
                $table->json('supported_currencies')->nullable();
                $table->decimal('minimum_amount', 14, 2)->nullable();
                $table->decimal('maximum_amount', 14, 2)->nullable();
                $table->boolean('is_visible')->default(true);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_payments')) {
            Schema::create('finance_payments', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('payment_method_id')->nullable()->constrained('finance_payment_methods')->nullOnDelete();
                $table->string('provider')->nullable();
                $table->string('external_transaction_id')->nullable()->unique();
                $table->string('transaction_reference')->nullable()->index();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->string('status')->default('pending')->index();
                $table->dateTime('paid_at')->nullable();
                $table->dateTime('confirmed_at')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('verification_notes')->nullable();
                $table->string('idempotency_key')->nullable()->unique();
                $table->timestamps();
                $table->index(['client_id', 'status', 'currency']);
            });
        }

        if (! Schema::hasTable('finance_payment_allocations')) {
            Schema::create('finance_payment_allocations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_id')->constrained('finance_payments')->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained('finance_invoices')->cascadeOnDelete();
                $table->decimal('amount', 14, 2);
                $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['invoice_id', 'payment_id']);
            });
        }

        if (! Schema::hasTable('finance_payment_proofs')) {
            Schema::create('finance_payment_proofs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('finance_invoices')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('finance_orders')->nullOnDelete();
                $table->foreignId('payment_method_id')->nullable()->constrained('finance_payment_methods')->nullOnDelete();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->date('transfer_date')->nullable();
                $table->string('transaction_reference');
                $table->string('disk')->default('local');
                $table->string('file_path');
                $table->string('original_name');
                $table->string('mime_type');
                $table->unsignedBigInteger('file_size');
                $table->string('status')->default('submitted')->index();
                $table->text('notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'status']);
            });
        }

        if (! Schema::hasTable('finance_payment_verifications')) {
            Schema::create('finance_payment_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_proof_id')->unique()->constrained('finance_payment_proofs')->cascadeOnDelete();
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('under_review');
                $table->text('notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_receipts')) {
            Schema::create('finance_receipts', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('payment_id')->unique()->constrained('finance_payments')->cascadeOnDelete();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->dateTime('issued_at');
                $table->json('snapshot')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_payment_gateways')) {
            Schema::create('finance_payment_gateways', function (Blueprint $table): void {
                $table->id();
                $table->string('provider')->unique();
                $table->string('mode')->default('test');
                $table->boolean('is_enabled')->default(false);
                $table->text('credentials')->nullable();
                $table->json('supported_currencies')->nullable();
                $table->json('capabilities')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_webhook_events')) {
            Schema::create('finance_webhook_events', function (Blueprint $table): void {
                $table->id();
                $table->string('provider');
                $table->string('provider_event_id');
                $table->json('payload');
                $table->string('status')->default('received');
                $table->text('error_message')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
                $table->unique(['provider', 'provider_event_id']);
            });
        }
    }

    private function createSubscriptionTables(): void
    {
        if (! Schema::hasTable('finance_subscriptions')) {
            Schema::create('finance_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->string('status')->default('pending')->index();
                $table->char('currency', 3)->default('USD');
                $table->decimal('amount', 14, 2)->default(0);
                $table->string('billing_frequency')->default('monthly');
                $table->unsignedInteger('trial_days')->default(0);
                $table->date('starts_at')->nullable();
                $table->date('next_billing_at')->nullable();
                $table->date('ends_at')->nullable();
                $table->date('cancel_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('provider')->nullable();
                $table->string('external_id')->nullable()->unique();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_subscription_items')) {
            Schema::create('finance_subscription_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('subscription_id')->constrained('finance_subscriptions')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->string('description');
                $table->decimal('quantity', 12, 4)->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_subscription_events')) {
            Schema::create('finance_subscription_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('subscription_id')->constrained('finance_subscriptions')->cascadeOnDelete();
                $table->string('event_type');
                $table->json('payload')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_refunds')) {
            Schema::create('finance_refunds', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('payment_id')->constrained('finance_payments')->cascadeOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('finance_invoices')->nullOnDelete();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->string('status')->default('requested')->index();
                $table->text('reason')->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_credit_notes')) {
            Schema::create('finance_credit_notes', function (Blueprint $table): void {
                $table->id();
                $table->string('number')->unique();
                $table->foreignId('invoice_id')->constrained('finance_invoices')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->string('status')->default('draft')->index();
                $table->text('reason')->nullable();
                $table->date('issued_at')->nullable();
                $table->json('snapshot')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_credit_note_items')) {
            Schema::create('finance_credit_note_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('credit_note_id')->constrained('finance_credit_notes')->cascadeOnDelete();
                $table->string('description');
                $table->decimal('quantity', 12, 4)->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    private function createExpenseTables(): void
    {
        if (! Schema::hasTable('finance_expense_categories')) {
            Schema::create('finance_expense_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_vendors')) {
            Schema::create('finance_vendors', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('billing_address')->nullable();
                $table->char('currency', 3)->default('USD');
                $table->string('status')->default('active')->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('finance_expenses')) {
            Schema::create('finance_expenses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('finance_expense_categories')->nullOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained('finance_vendors')->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('description');
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3)->default('USD');
                $table->string('status')->default('draft')->index();
                $table->date('expense_date');
                $table->dateTime('approved_at')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->string('receipt_path')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['expense_date', 'status', 'currency']);
            });
        }
    }

    private function createReportingTables(): void
    {
        if (! Schema::hasTable('finance_transactions')) {
            Schema::create('finance_transactions', function (Blueprint $table): void {
                $table->id();
                $table->string('transaction_type');
                $table->string('direction');
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->dateTime('occurred_at');
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['reference_type', 'reference_id']);
                $table->index(['transaction_type', 'occurred_at', 'currency']);
            });
        }

        if (! Schema::hasTable('finance_billing_settings')) {
            Schema::create('finance_billing_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->boolean('is_sensitive')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['finance_billing_settings', 'finance_transactions', 'finance_expenses', 'finance_vendors', 'finance_expense_categories', 'finance_credit_note_items', 'finance_credit_notes', 'finance_refunds', 'finance_subscription_events', 'finance_subscription_items', 'finance_subscriptions', 'finance_webhook_events', 'finance_payment_gateways', 'finance_receipts', 'finance_payment_verifications', 'finance_payment_proofs', 'finance_payment_allocations', 'finance_payments', 'finance_payment_methods', 'finance_invoice_items', 'finance_invoices', 'finance_invoice_sequences', 'finance_order_items', 'finance_orders', 'finance_contracts', 'finance_quotation_versions', 'finance_package_addons', 'finance_package_prices', 'finance_discounts', 'finance_tax_rates', 'finance_exchange_rates', 'finance_currencies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
