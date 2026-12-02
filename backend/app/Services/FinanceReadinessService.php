<?php

namespace App\Services;

use App\Models\Client;
use App\Models\FinanceAccountingBook;
use App\Models\FinanceAccountingSourceEvent;
use App\Models\FinanceLegalEntity;
use Illuminate\Support\Facades\DB;

final class FinanceReadinessService
{
    public function forTenant(Client $tenant): array
    {
        $workspace = DB::table('tenant_workspace_settings as settings')
            ->join('workspace_definitions as workspaces', 'workspaces.id', '=', 'settings.workspace_definition_id')
            ->where('settings.client_id', $tenant->id)
            ->where('workspaces.key', 'finance')
            ->first(['settings.enabled', 'settings.provisioning_status', 'settings.configuration_version']);

        $entities = FinanceLegalEntity::query()->where('client_id', $tenant->id)->get(['id', 'status', 'functional_currency']);
        $books = FinanceAccountingBook::query()->where('client_id', $tenant->id)->get(['id', 'entity_id', 'status', 'functional_currency']);
        $bookIds = $books->pluck('id');
        $accountsByBook = DB::table('finance_accounting_accounts')->whereIn('book_id', $bookIds)->where('status', 'active')->select('book_id')->distinct()->pluck('book_id');
        $periodsByBook = DB::table('finance_accounting_periods')->whereIn('book_id', $bookIds)->select('book_id')->distinct()->pluck('book_id');
        $failedEvents = FinanceAccountingSourceEvent::query()->whereIn('book_id', $bookIds)->whereIn('status', ['failed', 'error'])->count();
        $pendingEvents = FinanceAccountingSourceEvent::query()->whereIn('book_id', $bookIds)->where('status', 'pending')->count();

        $blockers = [];
        if (! $workspace || ! $workspace->enabled) $blockers[] = 'Finance Workspace is not enabled for this tenant.';
        if ($workspace && $workspace->provisioning_status !== 'ready') $blockers[] = 'Finance Workspace provisioning is not ready.';
        if ($entities->isEmpty()) $blockers[] = 'No tenant-owned legal entity is configured.';
        if ($books->isEmpty()) $blockers[] = 'No tenant-owned accounting book is configured.';
        if ($books->contains(fn ($book) => ! $book->entity_id)) $blockers[] = 'At least one accounting book has no legal entity owner.';
        if ($books->isNotEmpty() && $accountsByBook->count() < $books->count()) $blockers[] = 'At least one accounting book has no active Chart of Accounts.';
        if ($books->isNotEmpty() && $periodsByBook->count() < $books->count()) $blockers[] = 'At least one accounting book has no accounting period.';
        if ($failedEvents > 0) $blockers[] = 'Accounting source events require review.';

        return [
            'tenant_id' => $tenant->id,
            'lifecycle_status' => $tenant->status,
            'finance_workspace' => [
                'entitled' => (bool) $workspace,
                'enabled' => (bool) ($workspace?->enabled ?? false),
                'provisioning_status' => $workspace?->provisioning_status ?? 'not_configured',
                'configuration_version' => $workspace?->configuration_version,
            ],
            'legal_entities' => ['total' => $entities->count(), 'active' => $entities->where('status', 'active')->count()],
            'accounting_books' => ['total' => $books->count(), 'active' => $books->where('status', 'active')->count(), 'with_active_coa' => $accountsByBook->count(), 'with_periods' => $periodsByBook->count()],
            'posting' => ['pending_source_events' => $pendingEvents, 'failed_source_events' => $failedEvents],
            'state' => $blockers ? 'configuration_incomplete' : 'ready_for_eligible_operations',
            'blocking_errors' => array_values(array_unique($blockers)),
            'confidential_data_boundary' => 'Operational readiness metadata only. Revenue, balances, payroll, bank details, and invoice amounts are excluded.',
            'verified_at' => now()->toIso8601String(),
        ];
    }
}
