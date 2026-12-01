<?php

namespace App\Services;

use App\Models\FinanceAccountingAccount;
use App\Models\FinanceAccountingJournal;
use App\Models\FinanceAccountingSourceEvent;
use App\Models\FinanceExpense;
use App\Models\FinanceFixedAsset;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinancePaymentProof;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FinanceControlCenterService
{
    public function __construct(private readonly FinanceMoney $money) {}

    public function overview(array $filters = []): array
    {
        $from = CarbonImmutable::parse($filters['from'] ?? now()->subMonths(11)->startOfMonth())->startOfDay();
        $to = CarbonImmutable::parse($filters['to'] ?? now())->endOfDay();
        $currency = isset($filters['currency']) && $filters['currency'] !== '' ? strtoupper((string) $filters['currency']) : null;

        $byCurrency = [];
        $invoices = FinanceInvoice::query()
            ->where('status', '!=', 'void')
            ->whereBetween('created_at', [$from, $to])
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->get(['currency', 'total', 'status', 'project_id']);
        $billedStatuses = ['approved', 'issued', 'partially_paid', 'paid', 'overdue'];
        foreach ($invoices as $invoice) {
            $this->ensureCurrency($byCurrency, $invoice->currency);
            $byCurrency[$invoice->currency]['invoiced_revenue'] = $this->money->add($byCurrency[$invoice->currency]['invoiced_revenue'], (string) $invoice->total);
            if (in_array($invoice->status, $billedStatuses, true)) {
                $byCurrency[$invoice->currency]['billed_revenue'] = $this->money->add($byCurrency[$invoice->currency]['billed_revenue'], (string) $invoice->total);
            }
        }

        $payments = FinancePayment::query()
            ->where('status', 'confirmed')
            ->whereBetween('confirmed_at', [$from, $to])
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->get(['currency', 'amount', 'project_id']);
        foreach ($payments as $payment) {
            $this->ensureCurrency($byCurrency, $payment->currency);
            $byCurrency[$payment->currency]['verified_collections'] = $this->money->add($byCurrency[$payment->currency]['verified_collections'], (string) $payment->amount);
        }

        $expenses = FinanceExpense::query()
            ->whereIn('status', ['approved', 'paid'])
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->get(['currency', 'amount']);
        foreach ($expenses as $expense) {
            $this->ensureCurrency($byCurrency, $expense->currency);
            $byCurrency[$expense->currency]['recognized_expenses'] = $this->money->add($byCurrency[$expense->currency]['recognized_expenses'], (string) $expense->amount);
            if ($expense->project_id) {
                $byCurrency[$expense->currency]['direct_project_costs'] = $this->money->add($byCurrency[$expense->currency]['direct_project_costs'], (string) $expense->amount);
            }
        }

        // Point-in-time receivables include invoices raised before the selected period.
        $openInvoices = FinanceInvoice::query()
            ->where('status', '!=', 'void')
            ->where('created_at', '<=', $to)
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->get(['currency', 'total', 'paid_amount', 'credit_amount', 'status']);
        foreach ($openInvoices as $invoice) {
            if (! in_array($invoice->status, $billedStatuses, true)) {
                continue;
            }
            $balance = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if ($this->money->compare($balance, '0') <= 0) {
                continue;
            }
            $this->ensureCurrency($byCurrency, $invoice->currency);
            $byCurrency[$invoice->currency]['outstanding_receivables'] = $this->money->add($byCurrency[$invoice->currency]['outstanding_receivables'], $balance);
        }

        foreach ($byCurrency as $code => $metrics) {
            $byCurrency[$code]['gross_profit'] = $this->money->subtract($metrics['billed_revenue'], $metrics['direct_project_costs']);
            $byCurrency[$code]['operating_profit'] = $this->money->subtract($metrics['billed_revenue'], $metrics['recognized_expenses']);
            $byCurrency[$code]['net_cash_flow'] = $this->money->subtract($metrics['verified_collections'], $metrics['recognized_expenses']);
        }

        $pendingApprovals = [
            'payment_proofs' => FinancePaymentProof::whereIn('status', ['submitted', 'under_review'])->count(),
            'expenses' => FinanceExpense::whereIn('status', ['submitted', 'under_review', 'pending_approval'])->count(),
            'invoices' => FinanceInvoice::where('status', 'pending_approval')->count(),
            'journals' => FinanceAccountingJournal::whereIn('status', ['submitted', 'approved'])->count(),
        ];
        $sourceEvents = [
            'pending' => FinanceAccountingSourceEvent::where('status', 'pending')->count(),
            'failed' => FinanceAccountingSourceEvent::whereIn('status', ['failed', 'error'])->count(),
            'posted' => FinanceAccountingSourceEvent::whereIn('status', ['posted', 'completed'])->count(),
        ];
        $integrity = $this->integritySummary();

        return [
            'scope' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'currency' => $currency,
                'timezone' => config('app.timezone', 'UTC'),
                'data_freshness' => now()->toIso8601String(),
            ],
            'kpis' => [
                'recognized_revenue' => null,
                'invoiced_revenue' => $this->displayTotal($byCurrency, 'invoiced_revenue'),
                'verified_collections' => $this->displayTotal($byCurrency, 'verified_collections'),
                'outstanding_receivables' => $this->displayTotal($byCurrency, 'outstanding_receivables'),
                'outstanding_payables' => null,
                'recognized_expenses' => $this->displayTotal($byCurrency, 'recognized_expenses'),
                'gross_profit' => $this->displayTotal($byCurrency, 'gross_profit'),
                'operating_profit' => $this->displayTotal($byCurrency, 'operating_profit'),
                'bank_cash_balances' => null,
                'restricted_cash' => null,
                'operating_cash_flow' => $this->displayTotal($byCurrency, 'net_cash_flow'),
                'budget_utilization' => null,
                'asset_register_value' => $this->assetValue($currency),
                'payroll_tax_liabilities' => null,
            ],
            'by_currency' => $byCurrency,
            'attention' => [
                'pending_approvals' => $pendingApprovals,
                'pending_approval_total' => array_sum($pendingApprovals),
                'unposted_financial_events' => $sourceEvents['pending'],
                'accounting_posting_exceptions' => $sourceEvents['failed'],
                'unbalanced_posted_journals' => $integrity['unbalanced_posted_journals'],
                'reconciliation_discrepancies' => null,
                'failed_financial_jobs' => $this->tableCount('failed_jobs'),
            ],
            'integrity' => $integrity,
            'system_health' => $this->systemHealth(),
            'module_status' => $this->moduleStatus(),
            'source_registry' => $this->sourceRegistry(),
            'definitions' => [
                'recognized_revenue' => 'Unavailable: no authoritative revenue-recognition schedule or posted recognition event is connected to this read model.',
                'invoiced_revenue' => 'Non-void invoice totals created inside the selected period; this is billed activity, not recognized revenue.',
                'verified_collections' => 'Confirmed payment records inside the selected period. A browser redirect or uploaded proof is not settlement evidence.',
                'outstanding_receivables' => 'Issued/approved invoice balances at the end of the selected period after stored payments and credits.',
                'bank_cash_balances' => 'Unavailable: the current bank registry stores opening balances and statement metadata, not a reconciled current balance.',
                'outstanding_payables' => 'Unavailable: no authoritative supplier-bill payable control balance is connected to this read model.',
                'budget_utilization' => 'Unavailable: approved planning budgets and operational actuals are not yet linked by a verified accounting definition.',
            ],
            'readiness' => $this->readiness($sourceEvents, $integrity),
        ];
    }

    private function ensureCurrency(array &$byCurrency, ?string $currency): void
    {
        $code = strtoupper((string) $currency);
        if ($code === '') {
            return;
        }
        $byCurrency[$code] ??= [
            'invoiced_revenue' => '0.00',
            'billed_revenue' => '0.00',
            'verified_collections' => '0.00',
            'outstanding_receivables' => '0.00',
            'recognized_expenses' => '0.00',
            'direct_project_costs' => '0.00',
            'gross_profit' => '0.00',
            'operating_profit' => '0.00',
            'net_cash_flow' => '0.00',
        ];
    }

    private function displayTotal(array $byCurrency, string $field): string|array|null
    {
        if ($byCurrency === []) {
            return null;
        }
        $values = [];
        foreach ($byCurrency as $currency => $metrics) {
            $values[$currency] = $metrics[$field] ?? '0.00';
        }
        return count($values) === 1 ? array_values($values)[0] : $values;
    }

    private function assetValue(?string $currency): string|array|null
    {
        $assets = FinanceFixedAsset::query()->whereNotIn('operational_status', ['disposed', 'written_off'])->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'capitalized_cost', 'accumulated_depreciation', 'accumulated_impairment']);
        $totals = [];
        foreach ($assets as $asset) {
            $totals[$asset->currency] = $this->money->add($totals[$asset->currency] ?? '0', $this->money->subtract((string) $asset->capitalized_cost, $this->money->add((string) $asset->accumulated_depreciation, (string) $asset->accumulated_impairment)));
        }
        return $this->displayTotal(array_map(fn ($value) => ['asset_register_value' => $value], $totals), 'asset_register_value');
    }

    private function integritySummary(): array
    {
        $unbalanced = 0;
        $posted = FinanceAccountingJournal::with('lines')->where('status', 'posted')->get();
        foreach ($posted as $journal) {
            foreach ($journal->lines->groupBy('currency') as $lines) {
                $debit = $lines->reduce(fn ($total, $line) => $this->money->add($total, (string) $line->debit), '0');
                $credit = $lines->reduce(fn ($total, $line) => $this->money->add($total, (string) $line->credit), '0');
                if ($this->money->compare($debit, $credit) !== 0) {
                    $unbalanced++;
                    break;
                }
            }
        }

        return [
            'posted_journals_checked' => $posted->count(),
            'unbalanced_posted_journals' => $unbalanced,
            'source_events_pending' => FinanceAccountingSourceEvent::where('status', 'pending')->count(),
            'source_events_failed' => FinanceAccountingSourceEvent::whereIn('status', ['failed', 'error'])->count(),
            'unmapped_accounts' => FinanceAccountingAccount::whereNull('statement_section')->count(),
            'statement_verification' => 'Not verified: the current accounting service exposes trial balance, P&L, and balance sheet reads but not a complete cash-flow/equity reconciliation gate.',
        ];
    }

    private function systemHealth(): array
    {
        try {
            DB::connection()->getPdo();
            $database = ['status' => 'healthy', 'evidence' => 'Database connection established for this request.'];
        } catch (\Throwable) {
            $database = ['status' => 'unavailable', 'evidence' => 'Database connection could not be verified.'];
        }

        return [
            'database' => $database,
            'queue_backlog' => $this->tableCount('jobs'),
            'failed_jobs' => $this->tableCount('failed_jobs'),
            'private_storage' => ['status' => 'not_verified', 'evidence' => 'No storage probe is executed by this read-only endpoint.'],
            'backup_restore' => ['status' => 'not_verified', 'evidence' => 'Backup files are not treated as restoration evidence.'],
            'operational_health_boundary' => 'A healthy API/database connection does not prove accounting completeness or statement accuracy.',
        ];
    }

    private function tableCount(string $table): int|null
    {
        if (! Schema::hasTable($table)) {
            return null;
        }
        return (int) DB::table($table)->count();
    }

    private function moduleStatus(): array
    {
        return [
            ['module' => 'Billing and collections', 'status' => 'partial', 'evidence' => '/finance/dashboard, invoice/payment tests', 'boundary' => 'Recognition and payables are not authoritative here.'],
            ['module' => 'Accounting and statements', 'status' => 'partial', 'evidence' => 'Phase 11 accounting routes and posted journal checks', 'boundary' => 'Manual posting workflow exists; complete source-event automation and cash-flow/equity verification remain open.'],
            ['module' => 'Tax and payroll', 'status' => 'partial', 'evidence' => 'Tax routes and versioned policies', 'boundary' => 'Payroll liabilities and statutory filing evidence are unavailable in this read model.'],
            ['module' => 'Assets and inventory', 'status' => 'partial', 'evidence' => 'Phase 13 asset/inventory routes', 'boundary' => 'Register values are operational snapshots; depreciation posting is not enabled.'],
            ['module' => 'Group finance and treasury', 'status' => 'partial', 'evidence' => 'Phase 14 entity, ownership, intercompany, FX and treasury foundation', 'boundary' => 'No approved consolidation snapshot or reconciled cash position is inferred.'],
            ['module' => 'Client Portal', 'status' => 'partial', 'evidence' => 'Client finance routes exist', 'boundary' => 'Visibility is authorization/lifecycle dependent and requires route-level E2E verification.'],
        ];
    }

    private function sourceRegistry(): array
    {
        return [
            ['fact' => 'Invoices and credit notes', 'authoritative_source' => 'finance_invoices / finance_credit_notes', 'used_by' => ['billed revenue', 'receivables'], 'status' => 'available'],
            ['fact' => 'Verified collections', 'authoritative_source' => 'finance_payments where status=confirmed', 'used_by' => ['verified collections'], 'status' => 'available'],
            ['fact' => 'Posted accounting balances', 'authoritative_source' => 'finance_accounting_journals and journal lines where status=posted', 'used_by' => ['journal integrity'], 'status' => 'available'],
            ['fact' => 'Approved expenses', 'authoritative_source' => 'finance_expenses where status=approved or paid', 'used_by' => ['recognized operational expense'], 'status' => 'available'],
            ['fact' => 'Bank balance', 'authoritative_source' => 'reconciled bank statement / GL control account', 'used_by' => ['cash KPIs'], 'status' => 'unavailable'],
            ['fact' => 'Supplier payables', 'authoritative_source' => 'approved supplier bills and AP control account', 'used_by' => ['payables KPIs'], 'status' => 'unavailable'],
            ['fact' => 'Recognized revenue', 'authoritative_source' => 'approved revenue recognition schedule and posted effect', 'used_by' => ['recognized revenue', 'P&L'], 'status' => 'unavailable'],
            ['fact' => 'Consolidated statements', 'authoritative_source' => 'approved consolidation snapshot', 'used_by' => ['group reporting'], 'status' => 'unavailable'],
        ];
    }

    private function readiness(array $sourceEvents, array $integrity): array
    {
        $blockers = [
            'Production readiness has not been evidenced by a qualified accounting review, restoration exercise, and browser E2E run.',
            'Bank/cash, supplier payables, payroll liabilities, recognized revenue, and complete financial statements are unavailable in the unified read model.',
        ];
        if ($sourceEvents['pending'] > 0 || $sourceEvents['failed'] > 0) {
            $blockers[] = 'Accounting source events require review before a financial close can be considered complete.';
        }
        if ($integrity['unbalanced_posted_journals'] > 0) {
            $blockers[] = 'At least one posted journal is unbalanced.';
        }

        return ['decision' => 'NO-GO', 'blockers' => $blockers, 'boundary' => 'This is a read-only readiness assessment; it does not approve, post, reconcile, or alter financial records.'];
    }
}
