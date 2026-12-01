<?php

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Forward-only: add new registry permissions and attach them to built-in roles.
        // Existing custom role assignments are preserved by syncWithoutDetaching().
        app(AuthorizationSynchronizer::class)->synchronize();
    }

    public function down(): void
    {
        // Permission records are shared authorization data; rollback must not revoke
        // administrator access that may have been intentionally granted afterwards.
    }
};
