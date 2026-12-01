<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void
    {
        // Authorization synchronization is additive and must not remove permissions
        // that may have been assigned manually after this migration.
    }
};
