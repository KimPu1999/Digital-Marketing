<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void { app(AuthorizationSynchronizer::class)->synchronize(); }
    public function down(): void { /* Preserve shared authorization data on rollback. */ }
};
