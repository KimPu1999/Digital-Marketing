<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('status')->default('active')->index();
            $table->string('phone')->nullable();
            $table->string('company_name')->nullable();
            $table->string('timezone')->default('Asia/Rangoon');
            $table->string('language', 10)->default('en');
            $table->string('theme', 20)->default('system');
            $table->timestamp('last_login_at')->nullable()->index();
            $table->timestamp('password_changed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['status', 'phone', 'company_name', 'timezone', 'language', 'theme', 'last_login_at', 'password_changed_at']);
        });
    }
};
