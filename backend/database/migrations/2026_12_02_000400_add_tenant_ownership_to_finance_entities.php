<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('finance_legal_entities') && ! Schema::hasColumn('finance_legal_entities', 'client_id')) {
            Schema::table('finance_legal_entities', function (Blueprint $table): void {
                $table->foreignId('client_id')->nullable()->after('id')->constrained('clients')->nullOnDelete();
                $table->index(['client_id', 'status']);
            });
        }

        if (Schema::hasTable('finance_accounting_books') && ! Schema::hasColumn('finance_accounting_books', 'client_id')) {
            Schema::table('finance_accounting_books', function (Blueprint $table): void {
                $table->foreignId('client_id')->nullable()->after('id')->constrained('clients')->nullOnDelete();
                $table->index(['client_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        foreach (['finance_accounting_books', 'finance_legal_entities'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'client_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('client_id');
                });
            }
        }
    }
};
