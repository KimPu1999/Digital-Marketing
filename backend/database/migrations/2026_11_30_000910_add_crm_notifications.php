<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary(); $table->string('type'); $table->morphs('notifiable'); $table->text('data'); $table->timestamp('read_at')->nullable(); $table->timestamps();
            });
        }
        if (! Schema::hasColumn('follow_ups', 'reminder_notified_at')) Schema::table('follow_ups', fn (Blueprint $table) => $table->timestamp('reminder_notified_at')->nullable()->after('reminder_at'));
    }
    public function down(): void
    {
        if (Schema::hasColumn('follow_ups', 'reminder_notified_at')) Schema::table('follow_ups', fn (Blueprint $table) => $table->dropColumn('reminder_notified_at'));
        Schema::dropIfExists('notifications');
    }
};
