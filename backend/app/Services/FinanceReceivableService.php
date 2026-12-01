<?php

namespace App\Services;

use App\Models\FinanceInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

final class FinanceReceivableService
{
    private const ISSUED_STATUSES = ['approved', 'issued', 'partially_paid', 'paid', 'overdue'];

    public function __construct(private readonly FinanceMoney $money) {}

    public function invoices(array $filters = []): LengthAwarePaginator
    {
        $asOf = Carbon::parse($filters['as_of'] ?? now()->toDateString())->endOfDay();
        $query = FinanceInvoice::query()
            ->whereIn('status', self::ISSUED_STATUSES)
            ->where(function ($builder) use ($asOf): void {
                $builder->whereDate('issue_date', '<=', $asOf->toDateString())->orWhere(function ($nested) use ($asOf): void {
                    $nested->whereNull('issue_date')->where('created_at', '<=', $asOf);
                });
            })
            ->when($filters['currency'] ?? null, fn ($builder, $currency) => $builder->where('currency', strtoupper($currency)))
            ->when($filters['client_id'] ?? null, fn ($builder, $clientId) => $builder->where('client_id', $clientId))
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('number', 'like', "%{$search}%")->orWhere('currency', 'like', "%{$search}%");
                });
            })
            ->latest('due_date')->latest('id');

        $paginator = $query->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 100));
        $paginator->setCollection($paginator->getCollection()->map(fn (FinanceInvoice $invoice) => $this->present($invoice, $asOf)));

        return $paginator;
    }

    /** @return array<string, array<string, string>> */
    public function aging(array $filters = []): array
    {
        $asOf = Carbon::parse($filters['as_of'] ?? now()->toDateString())->endOfDay();
        $rows = FinanceInvoice::query()
            ->whereIn('status', self::ISSUED_STATUSES)
            ->where(function ($builder) use ($asOf): void {
                $builder->whereDate('issue_date', '<=', $asOf->toDateString())->orWhere(function ($nested) use ($asOf): void {
                    $nested->whereNull('issue_date')->where('created_at', '<=', $asOf);
                });
            })
            ->when($filters['currency'] ?? null, fn ($builder, $currency) => $builder->where('currency', strtoupper($currency)))
            ->get();

        $result = [];
        foreach ($rows as $invoice) {
            $item = $this->present($invoice, $asOf);
            $bucket = $item['aging_bucket'];
            $currency = $item['currency'];
            $result[$currency] ??= ['current' => '0.00', '1_30' => '0.00', '31_60' => '0.00', '61_90' => '0.00', 'over_90' => '0.00', 'unknown_due_date' => '0.00'];
            $result[$currency][$bucket] = $this->money->add($result[$currency][$bucket], $item['outstanding_balance']);
        }

        return $result;
    }

    /** @return array<string, string|int|null> */
    private function present(FinanceInvoice $invoice, Carbon $asOf): array
    {
        $outstanding = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
        $dueDate = $invoice->due_date;
        $overdueDays = $dueDate && $dueDate->lt($asOf) ? $dueDate->diffInDays($asOf) : 0;
        $bucket = ! $dueDate ? 'unknown_due_date' : ($overdueDays === 0 ? 'current' : ($overdueDays <= 30 ? '1_30' : ($overdueDays <= 60 ? '31_60' : ($overdueDays <= 90 ? '61_90' : 'over_90'))));

        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'client_id' => $invoice->client_id,
            'currency' => $invoice->currency,
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $dueDate?->toDateString(),
            'original_amount' => (string) $invoice->total,
            'credit_amount' => (string) $invoice->credit_amount,
            'verified_allocated_payments' => (string) $invoice->paid_amount,
            'outstanding_balance' => $outstanding,
            'overdue_days' => $overdueDays,
            'aging_bucket' => $bucket,
            'payment_status' => $invoice->status,
            'balance_status' => $this->money->compare($outstanding, '0') < 0 ? 'reconciliation_required' : ($this->money->compare($outstanding, '0') === 0 ? 'settled' : 'open'),
        ];
    }
}
