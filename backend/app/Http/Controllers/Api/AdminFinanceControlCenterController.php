<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinanceControlCenterService;
use App\Services\FinanceReadinessService;
use App\Models\Client;
use Illuminate\Http\Request;

final class AdminFinanceControlCenterController extends Controller
{
    public function __construct(private readonly FinanceControlCenterService $controlCenter) {}

    public function overview(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        return response()->json(['data' => $this->controlCenter->overview($filters)]);
    }

    public function tenantOverview(Request $request, Client $client, FinanceReadinessService $readiness)
    {
        return response()->json(['data' => $readiness->forTenant($client)]);
    }

    public function platformOperational(FinanceReadinessService $readiness)
    {
        $tenants = Client::query()->get(['id', 'status']);
        $readinessRows = $tenants->map(fn (Client $tenant) => $readiness->forTenant($tenant));
        $settings = \Illuminate\Support\Facades\DB::table('tenant_workspace_settings as settings')
            ->join('workspace_definitions as workspaces', 'workspaces.id', '=', 'settings.workspace_definition_id')
            ->where('workspaces.key', 'finance');

        return response()->json(['data' => [
            'tenant_counts' => [
                'finance_entitled' => $readinessRows->where('finance_workspace.entitled', true)->count(),
                'finance_enabled' => $readinessRows->where('finance_workspace.enabled', true)->count(),
                'finance_restricted' => $readinessRows->whereIn('state', ['configuration_incomplete', 'posting_restricted'])->count(),
                'requiring_accounting_setup' => $readinessRows->where('state', 'configuration_incomplete')->count(),
            ],
            'configuration_counts' => [
                'legal_entities' => \App\Models\FinanceLegalEntity::whereNotNull('client_id')->count(),
                'accounting_books' => \App\Models\FinanceAccountingBook::whereNotNull('client_id')->count(),
                'books_with_configuration_errors' => $readinessRows->sum(fn ($row) => count($row['blocking_errors'])),
            ],
            'posting_health' => [
                'failed_accounting_integration_events' => $readinessRows->sum('posting.failed_source_events'),
                'unresolved_posting_events' => $readinessRows->sum(fn ($row) => $row['posting']['pending_source_events'] + $row['posting']['failed_source_events']),
            ],
            'reconciliation' => ['status' => 'not_verified', 'reason' => 'No tenant-scoped reconciliation control result is exposed by the operational endpoint.'],
            'recovery' => ['status' => 'not_verified', 'reason' => 'Backup presence is not treated as restore verification.'],
            'last_verified_at' => now()->toIso8601String(),
            'boundary' => 'Platform operational metadata only. Confidential tenant financial amounts and documents are excluded.',
            'finance_workspace_filter' => ['configured_rows' => $settings->count()],
        ]]);
    }
}
