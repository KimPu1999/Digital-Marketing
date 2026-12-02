<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FeatureDefinition;
use App\Models\ResourceDefinition;
use App\Models\WorkspaceDefinition;
use App\Services\SecurityAuditService;
use App\Services\TenantEntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceManagementController extends Controller
{
    public function __construct(private readonly TenantEntitlementService $entitlements) {}

    public function overview(): mixed { return response()->json(['data' => $this->entitlements->overview()]); }

    public function workspaces(): mixed { return response()->json(['data' => WorkspaceDefinition::withCount('features')->orderBy('display_order')->get()]); }

    public function features(Request $request): mixed
    {
        $query = FeatureDefinition::query()->with('workspace:id,key,name')->orderBy('category')->orderBy('name');
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%')->orWhere('key', 'like', '%'.$request->string('search').'%'));
        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 25), 1), 100))]);
    }

    public function resources(): mixed { return response()->json(['data' => ResourceDefinition::orderBy('name')->get()]); }

    public function tenantWorkspaces(Client $client): mixed
    {
        return response()->json(['data' => ['tenant' => $client->only(['id', 'identifier', 'full_name', 'status']), 'workspaces' => $this->entitlements->workspaceManifest($client)]]);
    }

    public function updateTenantWorkspaces(Request $request, Client $client): mixed
    {
        $data = $request->validate(['workspace_key' => ['required', 'string', 'exists:workspace_definitions,key'], 'enabled' => ['required', 'boolean'], 'expected_version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000']]);
        $workspace = WorkspaceDefinition::where('key', $data['workspace_key'])->firstOrFail();
        $setting = $this->entitlements->setWorkspace($client, $workspace, (bool) $data['enabled'], $request->user()->id, (int) $data['expected_version']);
        app(SecurityAuditService::class)->event($request, 'platform.workspace.configuration_changed', 'warning', null, ['tenant_id' => $client->id, 'workspace' => $workspace->key, 'enabled' => $setting->enabled, 'configuration_version' => $setting->configuration_version, 'reason' => $data['reason']]);
        return response()->json(['data' => $setting->fresh(), 'manifest' => $this->entitlements->workspaceManifest($client)]);
    }

    public function tenantEntitlements(Client $client): mixed
    {
        return response()->json(['data' => collect(FeatureDefinition::with('workspace')->get())->map(fn (FeatureDefinition $feature): array => $this->entitlements->decide($client, $feature->key))->values()]);
    }

    public function tenantUsage(Client $client): mixed
    {
        $usage = DB::table('resource_usage_events as events')->join('resource_definitions as resources', 'resources.id', '=', 'events.resource_definition_id')->where('events.client_id', $client->id)->select('resources.key', 'resources.name', 'resources.unit')->selectRaw('SUM(events.quantity) as quantity')->groupBy('resources.id', 'resources.key', 'resources.name', 'resources.unit')->get();
        return response()->json(['data' => ['tenant_id' => $client->id, 'usage' => $usage, 'measurement_source' => 'resource_usage_events', 'unavailable_metrics' => []]]);
    }
}
