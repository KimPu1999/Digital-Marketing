<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('scoped_admin_settings')) Schema::create('scoped_admin_settings', function (Blueprint $table): void {
            $table->id(); $table->string('scope_type')->default('platform'); $table->unsignedBigInteger('scope_id')->default(0); $table->string('key'); $table->json('value')->nullable(); $table->unsignedInteger('version')->default(1); $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->unique(['scope_type', 'scope_id', 'key']);
        });
    }

    public function down(): void { Schema::dropIfExists('scoped_admin_settings'); }
};
