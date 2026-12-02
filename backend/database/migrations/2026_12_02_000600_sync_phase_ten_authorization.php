<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Keep newly introduced route permissions available after a normal deploy.
        // The synchronizer is additive and never removes manually assigned access.
        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void
    {
        // Permission records and assignments are intentionally not removed.
    }
};
