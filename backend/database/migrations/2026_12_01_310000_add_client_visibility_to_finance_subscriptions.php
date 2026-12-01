<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_subscriptions', 'client_visible')) {
            Schema::table('finance_subscriptions', function (Blueprint $table): void {
                $table->boolean('client_visible')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('finance_subscriptions', 'client_visible')) {
            Schema::table('finance_subscriptions', function (Blueprint $table): void {
                $table->dropColumn('client_visible');
            });
        }
    }
};
