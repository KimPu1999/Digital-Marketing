<?php

namespace App\Services;

use App\Models\Client;
use App\Models\FeatureDefinition;
use App\Models\ResourceDefinition;
use App\Models\TenantWorkspaceSetting;
use App\Models\WorkspaceDefinition;
use Illuminate\Support\Facades\DB;

class TenantEntitlementService
{
    public function workspaceManifest(Client $tenant): array
    {
        $workspaces = WorkspaceDefinition::query()->with('features')->orderBy('display_order')->get();
        $settings = TenantWorkspaceSetting::query()->where('client_id', $tenant->id)->get()->keyBy('workspace_definition_id');

        return $workspaces->map(function (WorkspaceDefinition $workspace) use ($tenant, $settings): array {
            $setting = $settings->get($workspace->id);
            $platformAvailable = $workspace->availability_status === 'implemented';
            $tenantEligible = in_array($tenant->status, ['active', 'trialing', 'prospect'], true);
            $enabled = $setting?->enabled ?? true;
            $provisioned = ($setting?->provisioning_status ?? 'ready') === 'ready';
            $allowed = $platformAvailable && $tenantEligible && $enabled && $provisioned;

            return [
                'key' => $workspace->key,
                'name' => $workspace->name,
                'description' => $workspace->description,
                'availability_status' => $workspace->availability_status,
                'platform_available' => $platformAvailable,
                'tenant_preference' => $enabled,
                'provisioning_status' => $setting?->provisioning_status ?? 'ready',
                'configuration_version' => $setting?->configuration_version ?? $workspace->configuration_version,
                'effective_access' => $allowed,
                'denial_reason' => $allowed ? null : ($tenantEligible ? ($platformAvailable ? ($enabled ? 'PROVISIONING_REQUIRED' : 'WORKSPACE_DISABLED') : 'FEATURE_UNAVAILABLE') : 'TENANT_INELIGIBLE'),
                'routes' => $workspace->routes ?? [],
                'features' => $workspace->features->map(fn (FeatureDefinition $feature): array => ['key' => $feature->key, 'name' => $feature->name, 'availability_status' => $feature->availability_status])->values()->all(),
            ];
        })->values()->all();
    }

    public function decide(Client $tenant, string $featureKey, string $action = 'view'): array
    {
        $feature = FeatureDefinition::query()->with('workspace')->where('key', $featureKey)->first();
        if (! $feature) return ['allowed' => false, 'feature' => $featureKey, 'action' => $action, 'reason_code' => 'FEATURE_UNKNOWN', 'message' => 'This feature is not registered.'];
        $workspace = collect($this->workspaceManifest($tenant))->firstWhere('key', $feature->workspace?->key);
        $allowed = $feature->availability_status === 'implemented' && ($workspace['effective_access'] ?? true);
        return ['allowed' => $allowed, 'feature' => $featureKey, 'action' => $action, 'tenant_id' => $tenant->id, 'workspace' => $feature->workspace?->key, 'reason_code' => $allowed ? null : ($workspace['denial_reason'] ?? 'FEATURE_UNAVAILABLE'), 'message' => $allowed ? null : 'This feature is not available for the current workspace configuration.'];
    }

    public function setWorkspace(Client $tenant, WorkspaceDefinition $workspace, bool $enabled, ?int $actorId, int $expectedVersion): TenantWorkspaceSetting
    {
        return DB::transaction(function () use ($tenant, $workspace, $enabled, $actorId, $expectedVersion): TenantWorkspaceSetting {
            $setting = TenantWorkspaceSetting::query()->where('client_id', $tenant->id)->where('workspace_definition_id', $workspace->id)->lockForUpdate()->first();
            if ($setting && $setting->configuration_version !== $expectedVersion) abort(409, 'ENTITLEMENT_VERSION_CONFLICT');
            return TenantWorkspaceSetting::updateOrCreate(['client_id' => $tenant->id, 'workspace_definition_id' => $workspace->id], ['enabled' => $enabled, 'provisioning_status' => 'ready', 'configuration_version' => ($setting?->configuration_version ?? 0) + 1, 'changed_by' => $actorId, 'changed_at' => now()]);
        });
    }

    public function overview(): array
    {
        $settings = TenantWorkspaceSetting::query();
        return ['kpis' => ['total_workspaces' => Client::count(), 'globally_available_workspaces' => WorkspaceDefinition::where('availability_status', 'implemented')->count(), 'enabled_tenant_workspaces' => (clone $settings)->where('enabled', true)->count(), 'restricted_workspaces' => (clone $settings)->where('enabled', false)->count(), 'registered_modules' => FeatureDefinition::count(), 'active_tenant_overrides' => DB::table('tenant_feature_overrides')->where('status', 'active')->count()], 'workspaces' => WorkspaceDefinition::withCount('features')->orderBy('display_order')->get(), 'resources' => ResourceDefinition::orderBy('name')->get(), 'measurement_source' => 'workspace_definitions, tenant_workspace_settings, feature_definitions, resource_definitions'];
    }
}
