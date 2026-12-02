<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspace_definitions')) {
            Schema::create('workspace_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('icon', 32)->nullable();
                $table->unsignedInteger('display_order')->default(0);
                $table->string('availability_status')->default('implemented')->index();
                $table->unsignedInteger('configuration_version')->default(1);
                $table->json('required_modules')->nullable();
                $table->json('required_permissions')->nullable();
                $table->json('routes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('feature_definitions')) {
            Schema::create('feature_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->foreignId('workspace_definition_id')->nullable()->constrained('workspace_definitions')->nullOnDelete();
                $table->string('name');
                $table->string('category')->default('general')->index();
                $table->string('availability_status')->default('implemented')->index();
                $table->json('supported_operations')->nullable();
                $table->json('required_permissions')->nullable();
                $table->unsignedInteger('configuration_version')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('feature_dependencies')) {
            Schema::create('feature_dependencies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('feature_definition_id')->constrained('feature_definitions')->cascadeOnDelete();
                $table->foreignId('depends_on_feature_id')->constrained('feature_definitions')->cascadeOnDelete();
                $table->string('dependency_type')->default('required');
                $table->timestamps();
                $table->unique(['feature_definition_id', 'depends_on_feature_id']);
            });
        }

        if (! Schema::hasTable('tenant_workspace_settings')) {
            Schema::create('tenant_workspace_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('workspace_definition_id')->constrained('workspace_definitions')->cascadeOnDelete();
                $table->boolean('enabled')->default(true);
                $table->string('provisioning_status')->default('ready')->index();
                $table->unsignedInteger('configuration_version')->default(1);
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('changed_at')->nullable();
                $table->timestamps();
                $table->unique(['client_id', 'workspace_definition_id']);
            });
        }

        if (! Schema::hasTable('tenant_feature_overrides')) {
            Schema::create('tenant_feature_overrides', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('feature_definition_id')->constrained('feature_definitions')->cascadeOnDelete();
                $table->string('override_type')->default('enable');
                $table->json('approved_value')->nullable();
                $table->text('reason');
                $table->string('authorization_reference')->nullable();
                $table->timestamp('effective_start')->nullable();
                $table->timestamp('effective_end')->nullable();
                $table->string('status')->default('draft')->index();
                $table->unsignedInteger('configuration_version')->default(1);
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['client_id', 'feature_definition_id', 'status']);
            });
        }

        if (! Schema::hasTable('resource_definitions')) {
            Schema::create('resource_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('unit', 32);
                $table->string('scope')->default('tenant');
                $table->string('measurement_window')->default('point_in_time');
                $table->string('reset_policy')->default('never');
                $table->string('hard_limit_behavior')->default('block_new_consumption');
                $table->unsignedSmallInteger('warning_threshold')->default(80);
                $table->boolean('unlimited_allowed')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('resource_usage_events')) {
            Schema::create('resource_usage_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('resource_definition_id')->constrained('resource_definitions')->cascadeOnDelete();
                $table->string('source_event_id');
                $table->decimal('quantity', 24, 6);
                $table->string('unit', 32);
                $table->timestamp('effective_at');
                $table->timestamp('recorded_at');
                $table->string('usage_period')->nullable()->index();
                $table->string('measurement_status')->default('confirmed')->index();
                $table->string('policy_version')->default('1');
                $table->string('correlation_id')->nullable()->index();
                $table->json('source_reference')->nullable();
                $table->timestamps();
                $table->unique(['client_id', 'resource_definition_id', 'source_event_id'], 'resource_usage_source_unique');
                $table->index(['client_id', 'resource_definition_id', 'effective_at']);
            });
        }

        if (! Schema::hasTable('resource_reservations')) {
            Schema::create('resource_reservations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
                $table->foreignId('resource_definition_id')->constrained('resource_definitions')->cascadeOnDelete();
                $table->decimal('quantity', 24, 6);
                $table->string('status')->default('active')->index();
                $table->string('source_reference');
                $table->timestamp('expires_at')->index();
                $table->timestamp('consumed_at')->nullable();
                $table->timestamps();
                $table->unique(['client_id', 'resource_definition_id', 'source_reference']);
            });
        }

        $now = now();
        foreach ([
            ['key' => 'agency', 'name' => 'Agency Workspace', 'description' => 'Clients, campaigns, projects, content, and delivery operations.', 'icon' => 'briefcase', 'display_order' => 10, 'routes' => ['/admin/agency'], 'required_permissions' => ['dashboard.read']],
            ['key' => 'business', 'name' => 'Business Workspace', 'description' => 'Organization, CRM, branches, and operational records.', 'icon' => 'building', 'display_order' => 20, 'routes' => ['/admin/crm'], 'required_permissions' => ['crm.read']],
            ['key' => 'finance', 'name' => 'Finance Workspace', 'description' => 'Commercial billing and tenant finance capabilities.', 'icon' => 'landmark', 'display_order' => 30, 'routes' => ['/admin/finance'], 'required_permissions' => ['finance.dashboard.read']],
            ['key' => 'employee', 'name' => 'Employee Workspace', 'description' => 'Assigned work, timesheets, and employee records.', 'icon' => 'users', 'display_order' => 40, 'routes' => ['/admin/employee'], 'required_permissions' => ['projects.read']],
            ['key' => 'client_portal', 'name' => 'Client Portal', 'description' => 'Authorized client-facing services and shared records.', 'icon' => 'globe', 'display_order' => 50, 'routes' => ['/client'], 'required_permissions' => []],
            ['key' => 'analytics', 'name' => 'Analytics Workspace', 'description' => 'Authorized business and marketing analytics.', 'icon' => 'chart', 'display_order' => 60, 'routes' => ['/admin/analytics'], 'required_permissions' => ['analytics.dashboard.view']],
            ['key' => 'ai', 'name' => 'AI Workspace', 'description' => 'Approved AI assistant and agent capabilities.', 'icon' => 'sparkles', 'display_order' => 70, 'routes' => ['/admin/ai'], 'required_permissions' => ['ai.dashboard.view']],
        ] as $workspace) {
            $workspace['routes'] = json_encode($workspace['routes']);
            $workspace['required_permissions'] = json_encode($workspace['required_permissions']);
            DB::table('workspace_definitions')->updateOrInsert(['key' => $workspace['key']], $workspace + ['required_modules' => json_encode([]), 'availability_status' => 'implemented', 'configuration_version' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $workspaceIds = DB::table('workspace_definitions')->pluck('id', 'key');
        foreach ([
            ['key' => 'workspace.access', 'name' => 'Workspace access', 'category' => 'platform', 'workspace' => null, 'permissions' => []],
            ['key' => 'crm.core', 'name' => 'CRM', 'category' => 'business', 'workspace' => 'business', 'permissions' => ['crm.read']],
            ['key' => 'finance.core', 'name' => 'Finance operations', 'category' => 'finance', 'workspace' => 'finance', 'permissions' => ['finance.dashboard.read']],
            ['key' => 'projects.core', 'name' => 'Projects', 'category' => 'agency', 'workspace' => 'agency', 'permissions' => ['projects.read']],
            ['key' => 'ai.assistant', 'name' => 'AI assistant', 'category' => 'advanced', 'workspace' => 'ai', 'permissions' => ['ai.assistant.use']],
        ] as $feature) {
            DB::table('feature_definitions')->updateOrInsert(['key' => $feature['key']], ['workspace_definition_id' => $feature['workspace'] ? ($workspaceIds[$feature['workspace']] ?? null) : null, 'name' => $feature['name'], 'category' => $feature['category'], 'availability_status' => 'implemented', 'supported_operations' => json_encode(['view']), 'required_permissions' => json_encode($feature['permissions']), 'configuration_version' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        foreach ([
            ['key' => 'internal_memberships', 'name' => 'Internal memberships', 'unit' => 'members', 'measurement_window' => 'point_in_time', 'reset_policy' => 'never'],
            ['key' => 'storage_bytes', 'name' => 'Storage', 'unit' => 'bytes', 'measurement_window' => 'point_in_time', 'reset_policy' => 'never'],
            ['key' => 'api_requests', 'name' => 'API requests', 'unit' => 'requests', 'measurement_window' => 'calendar_month', 'reset_policy' => 'calendar_month'],
            ['key' => 'ai_tokens', 'name' => 'AI tokens', 'unit' => 'tokens', 'measurement_window' => 'calendar_month', 'reset_policy' => 'calendar_month'],
        ] as $resource) {
            DB::table('resource_definitions')->updateOrInsert(['key' => $resource['key']], $resource + ['scope' => 'tenant', 'hard_limit_behavior' => 'block_new_consumption', 'warning_threshold' => 80, 'unlimited_allowed' => false, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_reservations');
        Schema::dropIfExists('resource_usage_events');
        Schema::dropIfExists('resource_definitions');
        Schema::dropIfExists('tenant_feature_overrides');
        Schema::dropIfExists('tenant_workspace_settings');
        Schema::dropIfExists('feature_dependencies');
        Schema::dropIfExists('feature_definitions');
        Schema::dropIfExists('workspace_definitions');
    }
};
