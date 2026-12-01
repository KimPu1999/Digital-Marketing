<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_bank_accounts')) {
            Schema::create('finance_bank_accounts', function (Blueprint $table): void {
                $table->id();
                $table->string('reference', 40)->unique();
                $table->string('bank_name', 160);
                $table->string('display_name', 160);
                $table->string('account_holder', 160)->nullable();
                $table->text('account_number_encrypted')->nullable();
                $table->string('masked_account_reference', 32)->nullable();
                $table->string('account_type', 40)->default('operating')->index();
                $table->char('currency', 3);
                $table->unsignedBigInteger('legal_entity_id')->nullable()->index();
                $table->boolean('is_restricted')->default(false);
                $table->decimal('opening_balance', 14, 2)->default(0);
                $table->date('opening_balance_date')->nullable();
                $table->string('reconciliation_frequency', 30)->default('monthly');
                $table->string('status', 24)->default('active')->index();
                $table->date('last_statement_date')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void {}
};
