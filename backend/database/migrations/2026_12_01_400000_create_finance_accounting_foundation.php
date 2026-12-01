<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_accounting_books')) {
            Schema::create('finance_accounting_books', function (Blueprint $table): void {
                $table->id();
                $table->string('reference')->unique();
                $table->string('name');
                $table->string('legal_entity')->nullable();
                $table->char('functional_currency', 3);
                $table->char('reporting_currency', 3)->nullable();
                $table->string('framework')->default('management_reporting');
                $table->string('timezone')->default('UTC');
                $table->unsignedTinyInteger('fiscal_year_start_month')->default(1);
                $table->string('status')->default('active')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_accounting_periods')) {
            Schema::create('finance_accounting_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('book_id')->constrained('finance_accounting_books')->cascadeOnDelete();
                $table->string('name');
                $table->date('period_start');
                $table->date('period_end');
                $table->string('status')->default('open')->index();
                $table->timestamp('closed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['book_id', 'period_start', 'period_end']);
                $table->index(['book_id', 'status', 'period_start']);
            });
        }

        if (! Schema::hasTable('finance_accounting_accounts')) {
            Schema::create('finance_accounting_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('book_id')->constrained('finance_accounting_books')->cascadeOnDelete();
                $table->string('code');
                $table->string('name');
                $table->string('account_class')->index();
                $table->string('account_group')->nullable()->index();
                $table->foreignId('parent_id')->nullable()->constrained('finance_accounting_accounts')->nullOnDelete();
                $table->string('normal_balance');
                $table->boolean('posting_allowed')->default(true);
                $table->boolean('control_account')->default(false);
                $table->string('statement_section')->nullable();
                $table->char('currency', 3)->nullable();
                $table->string('status')->default('active')->index();
                $table->date('effective_from')->nullable();
                $table->timestamps();
                $table->unique(['book_id', 'code']);
                $table->index(['book_id', 'account_class', 'status']);
            });
        }

        if (! Schema::hasTable('finance_accounting_journals')) {
            Schema::create('finance_accounting_journals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('book_id')->constrained('finance_accounting_books')->cascadeOnDelete();
                $table->foreignId('period_id')->nullable()->constrained('finance_accounting_periods')->nullOnDelete();
                $table->string('journal_number')->nullable()->unique();
                $table->string('journal_type')->default('manual')->index();
                $table->string('status')->default('draft')->index();
                $table->date('entry_date');
                $table->char('currency', 3);
                $table->text('description')->nullable();
                $table->string('source_type')->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('idempotency_key')->nullable()->unique();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();
                $table->index(['book_id', 'status', 'entry_date']);
                $table->index(['source_type', 'source_id']);
            });
        }

        if (! Schema::hasTable('finance_accounting_journal_lines')) {
            Schema::create('finance_accounting_journal_lines', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('journal_id')->constrained('finance_accounting_journals')->cascadeOnDelete();
                $table->foreignId('account_id')->constrained('finance_accounting_accounts')->restrictOnDelete();
                $table->text('description')->nullable();
                $table->decimal('debit', 18, 2)->default(0);
                $table->decimal('credit', 18, 2)->default(0);
                $table->char('currency', 3);
                $table->decimal('exchange_rate', 18, 8)->nullable();
                $table->decimal('base_debit', 18, 2)->nullable();
                $table->decimal('base_credit', 18, 2)->nullable();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('cost_center')->nullable()->index();
                $table->timestamps();
                $table->index(['journal_id', 'account_id']);
            });
        }

        if (! Schema::hasTable('finance_accounting_source_events')) {
            Schema::create('finance_accounting_source_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('book_id')->constrained('finance_accounting_books')->cascadeOnDelete();
                $table->string('source_type');
                $table->unsignedBigInteger('source_id');
                $table->string('event_type');
                $table->string('status')->default('pending')->index();
                $table->foreignId('journal_id')->nullable()->constrained('finance_accounting_journals')->nullOnDelete();
                $table->json('evidence')->nullable();
                $table->text('error')->nullable();
                $table->timestamps();
                $table->unique(['book_id', 'source_type', 'source_id', 'event_type'], 'finance_accounting_source_event_unique');
                $table->index(['source_type', 'source_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_accounting_source_events');
        Schema::dropIfExists('finance_accounting_journal_lines');
        Schema::dropIfExists('finance_accounting_journals');
        Schema::dropIfExists('finance_accounting_accounts');
        Schema::dropIfExists('finance_accounting_periods');
        Schema::dropIfExists('finance_accounting_books');
    }
};
