<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Services\AuthorizationSynchronizer;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_credit_notes', 'version')) {
            Schema::table('finance_credit_notes', function (Blueprint $table): void {
                $table->unsignedInteger('version')->default(1)->after('status');
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->foreignId('issued_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable()->after('issued_by');
                $table->timestamp('rejected_at')->nullable()->after('submitted_at');
                $table->text('rejection_reason')->nullable()->after('rejected_at');
                $table->boolean('client_visible')->default(false)->after('snapshot');
            });
        }

        if (! Schema::hasColumn('finance_credit_note_items', 'invoice_item_id')) {
            Schema::table('finance_credit_note_items', function (Blueprint $table): void {
                $table->foreignId('invoice_item_id')->nullable()->after('credit_note_id')->constrained('finance_invoice_items')->nullOnDelete();
                $table->decimal('tax_amount', 14, 2)->default(0)->after('unit_price');
            });
        }

        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void
    {
        // Additive financial controls are intentionally retained on rollback.
    }
};
