<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('projects') && ! Schema::hasColumn('projects', 'client_visible')) {
            Schema::table('projects', function (Blueprint $table): void {
                // Nullable preserves legacy client-assigned projects until an agency explicitly publishes/revokes them.
                $table->boolean('client_visible')->nullable()->after('customer_summary');
                $table->timestamp('client_visible_at')->nullable()->after('client_visible');
                $table->foreignId('client_visible_by')->nullable()->after('client_visible_at')->constrained('users')->nullOnDelete();
                $table->index(['client_id', 'client_visible', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'client_visible')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('client_visible_by');
                $table->dropColumn(['client_visible', 'client_visible_at']);
            });
        }
    }
};
