<?php

namespace App\Services;

use App\Models\AdvertisingBudgetReservation;
use App\Models\FinanceExpense;
use App\Models\FinanceInvoice;
use App\Models\FinancePlanningBudget;
use App\Models\ProjectBudget;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FinancePlanningService
{
    private const APPROVED_STATUSES = ['approved', 'active'];
    private const BILLED_STATUSES = ['approved', 'issued', 'partially_paid', 'paid', 'overdue'];

    public function __construct(private readonly FinanceMoney $money) {}

    /** @return array<string, mixed> */
    public function overview(array $filters = []): array
    {
        [$from, $to, $currency] = $this->period($filters);
        $budgets = FinancePlanningBudget::query()
            ->whereIn('status', self::APPROVED_STATUSES)
            ->whereDate('period_start', '<=', $to->toDateString())
            ->whereDate('period_end', '>=', $from->toDateString())
            ->when($currency, fn ($query) => $query->where('currency', $currency))
            ->with(['lines' => fn ($query) => $query->whereDate('period_start', '<=', $to->toDateString())->whereDate('period_end', '>=', $from->toDateString())])
            ->get();
        $invoices = FinanceInvoice::query()->whereIn('status', self::BILLED_STATUSES)->whereBetween('created_at', [$from, $to])->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'total']);
        $expenses = FinanceExpense::query()->whereIn('status', ['approved', 'paid'])->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'amount']);
        $reservations = AdvertisingBudgetReservation::query()->where('status', 'reserved')->where('created_at', '<=', $to)->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'amount']);
        $projectCommitments = ProjectBudget::query()->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'committed_cost']);

        $byCurrency = [];
        foreach ($budgets as $budget) {
            $code = strtoupper((string) $budget->currency);
            $byCurrency[$code] ??= $this->emptyCurrency();
            foreach ($budget->lines as $line) {
                $key = $budget->budget_type === 'revenue' ? 'approved_revenue_budget' : 'approved_expense_budget';
                $byCurrency[$code][$key] = $this->money->add($byCurrency[$code][$key] ?? '0.00', (string) $line->amount);
            }
        }
        foreach ($invoices as $invoice) {
            $code = strtoupper((string) $invoice->currency);
            $byCurrency[$code] ??= $this->emptyCurrency();
            $byCurrency[$code]['actual_revenue'] = $this->money->add($byCurrency[$code]['actual_revenue'] ?? '0.00', (string) $invoice->total);
            $byCurrency[$code]['revenue_source_count']++;
        }
        foreach ($expenses as $expense) {
            $code = strtoupper((string) $expense->currency);
            $byCurrency[$code] ??= $this->emptyCurrency();
            $byCurrency[$code]['actual_expense'] = $this->money->add($byCurrency[$code]['actual_expense'] ?? '0.00', (string) $expense->amount);
            $byCurrency[$code]['expense_source_count']++;
        }
        foreach ($reservations as $reservation) {
            $code = strtoupper((string) $reservation->currency);
            $byCurrency[$code] ??= $this->emptyCurrency();
            $byCurrency[$code]['open_commitments'] = $this->money->add($byCurrency[$code]['open_commitments'], (string) $reservation->amount);
            $byCurrency[$code]['commitment_source_count']++;
        }
        foreach ($projectCommitments as $commitment) {
            $code = strtoupper((string) $commitment->currency);
            $byCurrency[$code] ??= $this->emptyCurrency();
            if ($this->money->compare((string) $commitment->committed_cost, '0') > 0) {
                $byCurrency[$code]['open_commitments'] = $this->money->add($byCurrency[$code]['open_commitments'], (string) $commitment->committed_cost);
                $byCurrency[$code]['commitment_source_count']++;
            }
        }

        foreach ($byCurrency as $code => $metrics) {
            $hasRevenue = $metrics['revenue_source_count'] > 0;
            $hasExpense = $metrics['expense_source_count'] > 0;
            $hasRevenueBudget = $this->money->compare($metrics['approved_revenue_budget'], '0') !== 0;
            $hasExpenseBudget = $this->money->compare($metrics['approved_expense_budget'], '0') !== 0;
            $byCurrency[$code]['actual_revenue'] = $hasRevenue ? $metrics['actual_revenue'] : null;
            $byCurrency[$code]['actual_expense'] = $hasExpense ? $metrics['actual_expense'] : null;
            $byCurrency[$code]['revenue_variance'] = $hasRevenueBudget && $hasRevenue ? $this->money->subtract($metrics['actual_revenue'], $metrics['approved_revenue_budget']) : null;
            $byCurrency[$code]['expense_variance'] = $hasExpenseBudget && $hasExpense ? $this->money->subtract($metrics['approved_expense_budget'], $metrics['actual_expense']) : null;
            $byCurrency[$code]['budget_utilization'] = $hasExpenseBudget && $hasExpense ? bcmul(bcdiv($metrics['actual_expense'], $metrics['approved_expense_budget'], 8), '100', 2) : null;
            $byCurrency[$code]['available_budget'] = $hasExpenseBudget && $hasExpense ? $this->money->subtract($metrics['approved_expense_budget'], $this->money->add($metrics['actual_expense'], $metrics['open_commitments'])) : null;
            [$forecastRevenue, $forecastExpense] = $this->runRateForecast($metrics, $from, $to);
            $byCurrency[$code]['forecast_revenue'] = $forecastRevenue;
            $byCurrency[$code]['forecast_expense'] = $forecastExpense;
            $byCurrency[$code]['forecast_contribution'] = $forecastRevenue !== null && $forecastExpense !== null ? $this->money->subtract($forecastRevenue, $forecastExpense) : null;
            $byCurrency[$code]['status'] = $this->statusFor($metrics);
            unset($byCurrency[$code]['revenue_source_count'], $byCurrency[$code]['expense_source_count'], $byCurrency[$code]['commitment_source_count']);
        }

        return [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'currency' => $currency, 'timezone' => config('app.timezone')],
            'by_currency' => $byCurrency,
            'budget_count' => $budgets->count(),
            'kpis' => $this->kpis($byCurrency, $currency),
            'definitions' => [
                'actual_revenue' => 'Billed revenue from issued, non-void invoice records in the selected period; recognized revenue is not available from this planning source.',
                'actual_expense' => 'Approved or paid expense records in the selected period.',
                'approved_budget' => 'Lines from approved or active planning budgets only; draft and rejected plans are excluded.',
                'open_commitments' => 'Active advertising reservations plus positive project committed-cost fields; these are not recognized actual expenses.',
                'forecast' => 'A transparent run-rate projection from available actual source rows through the selected period end. It is not an accounting entry or an accuracy claim.',
            ],
            'boundaries' => [
                'currency_warning' => count($byCurrency) > 1 && ! $currency ? 'Currencies remain separate and are not combined.' : null,
                'accounting_status' => 'Planning records do not create journals, invoices, payments, or recognized revenue.',
                'missing_data' => 'A metric is null when its authoritative source has no rows in the selected period; it is not treated as zero.',
            ],
        ];
    }

    public function budgets(array $filters = []): LengthAwarePaginator
    {
        return FinancePlanningBudget::query()
            ->when(isset($filters['fiscal_year']), fn ($query) => $query->where('fiscal_year', (int) $filters['fiscal_year']))
            ->when(! empty($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(! empty($filters['currency']), fn ($query) => $query->where('currency', strtoupper((string) $filters['currency'])))
            ->withCount('lines')
            ->withSum('lines', 'amount')
            ->latest()
            ->paginate(min(max((int) ($filters['per_page'] ?? 50), 1), 100));
    }

    /** @param array<string, mixed> $data */
    public function createDraft(array $data, int $userId): FinancePlanningBudget
    {
        return DB::transaction(function () use ($data, $userId): FinancePlanningBudget {
            $lines = $data['lines'];
            $budgetData = collect($data)->except('lines')->all();
            $budgetData['reference'] ??= 'FPA-'.($data['fiscal_year'] ?? now()->year).'-'.strtoupper(Str::random(8));
            $budgetData['currency'] = strtoupper($budgetData['currency']);
            $budgetData['status'] = 'draft';
            $budgetData['created_by'] = $userId;
            $budget = FinancePlanningBudget::create($budgetData);
            $total = '0.00';
            foreach ($lines as $line) {
                $line['period_start'] = Carbon::parse($line['period_start'])->toDateString();
                $line['period_end'] = Carbon::parse($line['period_end'])->toDateString();
                $line['amount'] = $this->money->normalize($line['amount']);
                $total = $this->money->add($total, $line['amount']);
                $budget->lines()->create($line);
            }
            $budget->revisions()->create(['event_type' => 'created', 'version' => 1, 'total_amount' => $total, 'to_status' => 'draft', 'changed_by' => $userId]);
            return $budget->load('lines');
        });
    }

    public function submit(FinancePlanningBudget $budget, int $userId, ?string $reason = null): FinancePlanningBudget
    {
        return $this->transition($budget, 'draft', 'submitted', $userId, $reason, ['submitted_at' => now()]);
    }

    public function approve(FinancePlanningBudget $budget, int $userId, ?string $reason = null): FinancePlanningBudget
    {
        return $this->transition($budget, 'submitted', 'approved', $userId, $reason, ['approved_at' => now(), 'approved_by' => $userId]);
    }

    public function activate(FinancePlanningBudget $budget, int $userId, ?string $reason = null): FinancePlanningBudget
    {
        return $this->transition($budget, 'approved', 'active', $userId, $reason, ['activated_at' => now()]);
    }

    /** @return array<string, mixed> */
    private function emptyCurrency(): array
    {
        return ['approved_revenue_budget' => '0.00', 'approved_expense_budget' => '0.00', 'actual_revenue' => '0.00', 'actual_expense' => '0.00', 'open_commitments' => '0.00', 'revenue_source_count' => 0, 'expense_source_count' => 0, 'commitment_source_count' => 0];
    }

    /** @param array<string, array<string, mixed>> $byCurrency */
    private function kpis(array $byCurrency, ?string $currency): array
    {
        $keys = ['approved_revenue_budget', 'approved_expense_budget', 'actual_revenue', 'actual_expense', 'open_commitments', 'available_budget', 'revenue_variance', 'expense_variance', 'forecast_revenue', 'forecast_expense', 'forecast_contribution'];
        $result = [];
        foreach ($keys as $key) {
            $values = [];
            foreach ($byCurrency as $code => $metrics) {
                if ($metrics[$key] !== null) $values[$code] = $metrics[$key];
            }
            $result[$key] = $currency ? ($values[$currency] ?? null) : (count($values) === 1 ? array_values($values)[0] : $values);
        }
        return $result;
    }

    /** @param array<string, mixed> $metrics @return array{0: string|null, 1: string|null} */
    private function runRateForecast(array $metrics, Carbon $from, Carbon $to): array
    {
        $today = now()->startOfDay();
        if ($to->lessThanOrEqualTo($today) || $from->greaterThan($today)) return [null, null];
        $elapsedEnd = $today->lessThan($to) ? $today : $to;
        $elapsedDays = max(1, $from->diffInDays($elapsedEnd) + 1);
        $totalDays = max(1, $from->diffInDays($to) + 1);
        $revenue = $metrics['revenue_source_count'] > 0 ? $this->money->multiply((string) $metrics['actual_revenue'], (string) ($totalDays / $elapsedDays)) : null;
        $expense = $metrics['expense_source_count'] > 0 ? $this->money->multiply((string) $metrics['actual_expense'], (string) ($totalDays / $elapsedDays)) : null;
        return [$revenue, $expense];
    }

    private function statusFor(array $metrics): string
    {
        if ($metrics['revenue_source_count'] === 0 && $metrics['expense_source_count'] === 0 && $metrics['commitment_source_count'] === 0 && $metrics['approved_revenue_budget'] === '0.00' && $metrics['approved_expense_budget'] === '0.00') return 'no_source_data';
        if ($metrics['expense_source_count'] > 0 && $this->money->compare($metrics['approved_expense_budget'], '0') > 0 && $this->money->compare($metrics['available_budget'] ?? '0', '0') < 0) return 'over_budget';
        return 'available';
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string|null} */
    private function period(array $filters): array
    {
        $from = Carbon::parse($filters['from'] ?? now()->startOfYear()->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now()->endOfYear()->toDateString())->endOfDay();
        $currency = ! empty($filters['currency']) ? strtoupper((string) $filters['currency']) : null;
        return [$from, $to, $currency];
    }

    /** @param array<string, mixed> $attributes */
    private function transition(FinancePlanningBudget $budget, string $expected, string $status, int $userId, ?string $reason, array $attributes): FinancePlanningBudget
    {
        if ($budget->status !== $expected) {
            throw ValidationException::withMessages(['status' => "Budget must be {$expected} before it can become {$status}."]);
        }
        $total = (string) $budget->lines()->sum('amount');
        $from = $budget->status;
        $budget->update($attributes + ['status' => $status, 'version' => ((int) $budget->version) + 1]);
        $budget->revisions()->create(['event_type' => $status, 'version' => $budget->version, 'total_amount' => $total, 'from_status' => $from, 'to_status' => $status, 'reason' => $reason, 'changed_by' => $userId]);
        return $budget->fresh(['lines', 'revisions']);
    }
}
