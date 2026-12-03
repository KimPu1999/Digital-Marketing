<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('partners')) {
            Schema::table('partners', function (Blueprint $table): void {
                foreach (['contact_name', 'contact_email', 'phone', 'website', 'description'] as $column) {
                    if (! Schema::hasColumn('partners', $column)) $table->string($column)->nullable();
                }
                if (! Schema::hasColumn('partners', 'approved_by')) $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                if (! Schema::hasColumn('partners', 'suspended_at')) $table->timestamp('suspended_at')->nullable();
                if (! Schema::hasColumn('partners', 'terminated_at')) $table->timestamp('terminated_at')->nullable();
                if (! Schema::hasColumn('partners', 'agreement_accepted_at')) $table->timestamp('agreement_accepted_at')->nullable();
                if (! Schema::hasColumn('partners', 'privacy_consented_at')) $table->timestamp('privacy_consented_at')->nullable();
            });
        }

        if (! Schema::hasTable('partner_agencies')) {
            Schema::create('partner_agencies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->string('status')->default('attributed')->index();
                $table->timestamp('attributed_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['partner_id', 'client_id']);
            });
        }

        if (! Schema::hasTable('commission_ledger_entries')) {
            Schema::create('commission_ledger_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('finance_payments')->nullOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('finance_subscriptions')->nullOnDelete();
                $table->string('agreement_version')->nullable();
                $table->string('entry_type')->default('commission');
                $table->string('status')->default('pending')->index();
                $table->decimal('eligible_amount', 18, 2)->default(0);
                $table->decimal('commission_amount', 18, 2)->default(0);
                $table->decimal('rate', 8, 4)->nullable();
                $table->char('currency', 3);
                $table->timestamp('available_at')->nullable();
                $table->string('idempotency_key', 160)->unique();
                $table->json('evidence')->nullable();
                $table->timestamps();
                $table->index(['partner_id', 'currency', 'status']);
            });
        }

        if (! Schema::hasTable('partner_payout_accounts')) {
            Schema::create('partner_payout_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
                $table->string('label');
                $table->string('provider')->default('manual');
                $table->string('masked_reference');
                $table->string('destination_hash', 64);
                $table->string('status')->default('pending')->index();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->index(['partner_id', 'status']);
            });
        }

        if (! Schema::hasTable('partner_payout_requests')) {
            Schema::create('partner_payout_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
                $table->foreignId('payout_account_id')->constrained('partner_payout_accounts')->restrictOnDelete();
                $table->decimal('requested_amount', 18, 2);
                $table->decimal('approved_amount', 18, 2)->nullable();
                $table->char('currency', 3);
                $table->string('status')->default('requested')->index();
                $table->string('transfer_reference')->nullable();
                $table->string('failure_reason')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
                $table->index(['partner_id', 'currency', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_payout_requests');
        Schema::dropIfExists('partner_payout_accounts');
        Schema::dropIfExists('commission_ledger_entries');
        Schema::dropIfExists('partner_agencies');
        if (Schema::hasTable('partners')) {
            Schema::table('partners', function (Blueprint $table): void {
                foreach (['privacy_consented_at', 'agreement_accepted_at', 'terminated_at', 'suspended_at', 'approved_by', 'description', 'website', 'phone', 'contact_email', 'contact_name'] as $column) {
                    if (Schema::hasColumn('partners', $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
