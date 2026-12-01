<?php

namespace App\Services;

use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinanceSubscription;
use Illuminate\Support\Carbon;

final class FinanceRevenueService
{
    private const BILLED_STATUSES = ['approved', 'issued', 'partially_paid', 'paid', 'overdue'];

    public function __construct(private readonly FinanceMoney $money) {}

    /** @return array<string, mixed> */
    public function overview(array $filters = []): array
    {
        $to = Carbon::parse($filters['to'] ?? now()->toDateString())->endOfDay();
        $from = Carbon::parse($filters['from'] ?? $to->copy()->startOfMonth()->toDateString())->startOfDay();
        $currency = isset($filters['currency']) ? strtoupper((string) $filters['currency']) : null;
        $invoices = FinanceInvoice::query()->whereIn('status', self::BILLED_STATUSES)->whereBetween('created_at', [$from, $to])->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'total', 'paid_amount', 'credit_amount']);
        $payments = FinancePayment::query()->where('status', 'confirmed')->whereBetween('confirmed_at', [$from, $to])->when($currency, fn ($query) => $query->where('currency', $currency))->get(['currency', 'amount', 'confirmed_at']);
        $activeSubscriptions = FinanceSubscription::query()->where('status', 'active')->when($currency, fn ($query) => $query->where('currency', $currency))->get(['amount', 'billing_frequency', 'currency']);

        $byCurrency = [];
        foreach ($invoices as $invoice) {
            $code = $invoice->currency;
            $byCurrency[$code] ??= $this->emptyCurrency();
            $byCurrency[$code]['billed'] = $this->money->add($byCurrency[$code]['billed'], (string) $invoice->total);
            $byCurrency[$code]['outstanding'] = $this->money->add($byCurrency[$code]['outstanding'], $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount)));
            $byCurrency[$code]['credit_notes'] = $this->money->add($byCurrency[$code]['credit_notes'], (string) $invoice->credit_amount);
        }
        foreach ($payments as $payment) {
            $byCurrency[$payment->currency] ??= $this->emptyCurrency();
            $byCurrency[$payment->currency]['cash_collected'] = $this->money->add($byCurrency[$payment->currency]['cash_collected'], (string) $payment->amount);
        }
        foreach ($activeSubscriptions as $subscription) {
            $byCurrency[$subscription->currency] ??= $this->emptyCurrency();
            $monthly = $subscription->billing_frequency === 'annual' ? bcdiv((string) $subscription->amount, '12', 8) : (string) $subscription->amount;
            $byCurrency[$subscription->currency]['mrr'] = $this->money->add($byCurrency[$subscription->currency]['mrr'], $monthly);
        }
        foreach ($byCurrency as $code => $values) {
            $byCurrency[$code]['arr'] = $this->money->multiply($values['mrr'], '12');
            $byCurrency[$code]['collection_rate'] = $values['billed'] === '0.00' ? null : bcmul(bcdiv($values['cash_collected'], $values['billed'], 8), '100', 2);
        }

        return [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'currency' => $currency, 'timezone' => config('app.timezone')],
            'by_currency' => $byCurrency,
            'kpis' => [
                'billed_revenue' => $this->mapMetric($byCurrency, 'billed', $currency),
                'verified_cash_collected' => $this->mapMetric($byCurrency, 'cash_collected', $currency),
                'outstanding_receivables' => $this->mapMetric($byCurrency, 'outstanding', $currency),
                'monthly_recurring_revenue' => $this->mapMetric($byCurrency, 'mrr', $currency),
                'annual_recurring_revenue' => $this->mapMetric($byCurrency, 'arr', $currency),
                'recognized_revenue' => null,
                'deferred_revenue' => null,
                'unbilled_revenue' => null,
                'revenue_leakage' => null,
            ],
            'definitions' => [
                'billed_revenue' => 'Issued, non-void invoice totals created within the selected period.',
                'verified_cash_collected' => 'Confirmed payment records within the selected period; not recognized revenue.',
                'recognized_revenue' => 'Unavailable until an approved recognition policy and recognition events exist.',
                'mrr' => 'Active subscription amount normalized to a monthly amount; annual subscriptions are divided by 12.',
                'arr' => 'MRR multiplied by 12; a run-rate metric, not a booked or recognized revenue amount.',
            ],
            'boundaries' => ['currency_warning' => (count($byCurrency) > 1 && ! $currency) ? 'Currencies remain separate and are not combined.' : null, 'accounting_status' => 'No revenue-recognition journal or double-entry accounting source is available in this phase.'],
        ];
    }

    /** @return array<string, string|null> */
    private function emptyCurrency(): array
    {
        return ['billed' => '0.00', 'cash_collected' => '0.00', 'outstanding' => '0.00', 'credit_notes' => '0.00', 'mrr' => '0.00', 'arr' => '0.00', 'collection_rate' => null];
    }

    private function mapMetric(array $byCurrency, string $key, ?string $currency): string|array|null
    {
        $values = [];
        foreach ($byCurrency as $code => $metrics) $values[$code] = $metrics[$key];
        if ($currency) return $values[$currency] ?? '0.00';
        return count($values) === 1 ? array_values($values)[0] : $values;
    }
}
