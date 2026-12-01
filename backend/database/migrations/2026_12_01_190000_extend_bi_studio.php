<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bi_dashboards')) Schema::table('bi_dashboards', function (Blueprint $table): void {
            if (! Schema::hasColumn('bi_dashboards', 'category')) $table->string('category')->nullable();
            if (! Schema::hasColumn('bi_dashboards', 'workspace')) $table->string('workspace')->nullable();
            if (! Schema::hasColumn('bi_dashboards', 'tags')) $table->json('tags')->nullable();
            if (! Schema::hasColumn('bi_dashboards', 'status')) $table->string('status')->default('draft');
            if (! Schema::hasColumn('bi_dashboards', 'published_at')) $table->timestamp('published_at')->nullable();
            if (! Schema::hasColumn('bi_dashboards', 'is_favorite')) $table->boolean('is_favorite')->default(false);
            if (! Schema::hasColumn('bi_dashboards', 'version')) $table->unsignedInteger('version')->default(1);
        });
        if (! Schema::hasTable('bi_dashboard_versions')) Schema::create('bi_dashboard_versions', function (Blueprint $table): void {
            $table->id(); $table->foreignId('dashboard_id')->constrained('bi_dashboards')->cascadeOnDelete(); $table->unsignedInteger('version'); $table->string('status')->default('draft'); $table->json('configuration'); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('published_at')->nullable(); $table->text('change_summary')->nullable(); $table->timestamps(); $table->unique(['dashboard_id', 'version']);
        });
    }
    public function down(): void { Schema::dropIfExists('bi_dashboard_versions'); }
};
