<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Services\AuthorizationSynchronizer;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_expense_categories', 'code')) {
            Schema::table('finance_expense_categories', function (Blueprint $table): void {
                $table->string('code', 40)->nullable()->unique()->after('slug');
                $table->foreignId('parent_id')->nullable()->after('code')->constrained('finance_expense_categories')->nullOnDelete();
                $table->text('description')->nullable()->after('parent_id');
                $table->boolean('receipt_required')->default(false)->after('description');
                $table->boolean('reimbursement_eligible')->default(false)->after('receipt_required');
                $table->timestamp('archived_at')->nullable()->after('is_active');
            });
        }

        if (! Schema::hasColumn('finance_expenses', 'net_amount')) {
            Schema::table('finance_expenses', function (Blueprint $table): void {
                $table->decimal('net_amount', 14, 2)->nullable()->after('amount');
                $table->decimal('tax_amount', 14, 2)->default(0)->after('net_amount');
                $table->string('payment_source')->default('company_paid')->after('currency');
                $table->boolean('billable')->default(false)->after('payment_source');
                $table->text('business_purpose')->nullable()->after('description');
                $table->foreignId('employee_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->unsignedInteger('version')->default(1)->after('status');
                $table->timestamp('submitted_at')->nullable()->after('approved_at');
                $table->timestamp('recognized_at')->nullable()->after('submitted_at');
                $table->string('idempotency_key')->nullable()->unique()->after('receipt_path');
            });
        }

        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void
    {
        // Expense history and classification controls are retained on rollback.
    }
};
