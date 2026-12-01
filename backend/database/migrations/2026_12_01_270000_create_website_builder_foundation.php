<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_projects', function (Blueprint $table): void {
            $table->id(); $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name'); $table->string('website_type')->default('business'); $table->string('status')->default('draft')->index();
            $table->string('default_language', 10)->default('en'); $table->string('timezone', 80)->default('Asia/Yangon');
            $table->string('visibility')->default('private'); $table->json('theme_tokens')->nullable(); $table->json('domains')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->softDeletes();
        });
        Schema::table('pages', function (Blueprint $table): void {
            $table->foreignId('website_project_id')->nullable()->after('id')->constrained('website_projects')->nullOnDelete();
            $table->string('page_type')->default('static')->after('template'); $table->string('approval_status')->default('not_submitted')->after('status');
            $table->boolean('is_homepage')->default(false)->after('show_in_navigation'); $table->string('access_policy')->default('public')->after('visibility');
            $table->json('seo_settings')->nullable()->after('description'); $table->unsignedSmallInteger('builder_schema_version')->default(1)->after('template');
            $table->index(['website_project_id', 'status']);
        });
        Schema::create('website_forms', function (Blueprint $table): void {
            $table->id(); $table->foreignId('website_project_id')->constrained('website_projects')->cascadeOnDelete();
            $table->string('name'); $table->string('status')->default('draft'); $table->json('schema')->nullable();
            $table->string('submission_mode')->default('internal'); $table->string('success_message')->nullable(); $table->timestamps();
        });
        Schema::create('website_experiments', function (Blueprint $table): void {
            $table->id(); $table->foreignId('website_project_id')->constrained('website_projects')->cascadeOnDelete();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete(); $table->string('name');
            $table->string('status')->default('draft'); $table->json('variants')->nullable(); $table->string('primary_metric')->nullable();
            $table->timestamp('started_at')->nullable(); $table->timestamp('ended_at')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_experiments'); Schema::dropIfExists('website_forms');
        Schema::table('pages', function (Blueprint $table): void { $table->dropForeign(['website_project_id']); $table->dropColumn(['website_project_id', 'page_type', 'approval_status', 'is_homepage', 'access_policy', 'seo_settings', 'builder_schema_version']); });
        Schema::dropIfExists('website_projects');
    }
};
