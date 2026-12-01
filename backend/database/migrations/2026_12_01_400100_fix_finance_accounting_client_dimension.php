<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_accounting_journal_lines')) return;

        Schema::table('finance_accounting_journal_lines', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('finance_accounting_journal_lines')) return;

        Schema::table('finance_accounting_journal_lines', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->foreign('client_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
