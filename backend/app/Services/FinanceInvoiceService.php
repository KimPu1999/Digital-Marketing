<?php

namespace App\Services;

use App\Models\FinanceInvoice;
use App\Models\FinanceInvoiceItem;
use App\Models\FinancePayment;
use App\Models\FinancePaymentAllocation;
use App\Models\FinanceReceipt;
use App\Models\FinanceTransaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinanceInvoiceService
{
    public function __construct(private readonly FinanceMoney $money) {}

    /** @param array<string, mixed> $data */
    public function createInvoice(array $data, User $actor): FinanceInvoice
    {
        return DB::transaction(function () use ($data, $actor): FinanceInvoice {
            $items = $data['items'] ?? [];
            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'At least one invoice item is required.']);
            }
            $currency = strtoupper((string) ($data['currency'] ?? 'USD'));
            $subtotal = '0';
            $discount = '0';
            $tax = '0';
            $prepared = [];
            foreach ($items as $item) {
                $lineSubtotal = $this->money->multiply((string) ($item['quantity'] ?? '1'), (string) ($item['unit_price'] ?? '0'));
                $lineDiscount = $this->money->normalize((string) ($item['discount_amount'] ?? '0'));
                $lineTax = $this->money->normalize((string) ($item['tax_amount'] ?? '0'));
                $lineTotal = $this->money->subtract($this->money->add($lineSubtotal, $lineTax), $lineDiscount);
                if ($this->money->compare($lineTotal, '0') < 0) {
                    throw ValidationException::withMessages(['items' => 'Invoice line totals cannot be negative.']);
                }
                $subtotal = $this->money->add($subtotal, $lineSubtotal);
                $discount = $this->money->add($discount, $lineDiscount);
                $tax = $this->money->add($tax, $lineTax);
                $prepared[] = compact('item', 'lineDiscount', 'lineTax', 'lineTotal');
            }
            $total = $this->money->subtract($this->money->add($subtotal, $tax), $discount);
            $invoice = FinanceInvoice::create([
                'number' => $this->nextNumber('INV'),
                'client_id' => $data['client_id'] ?? null,
                'company_id' => $data['company_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'quotation_id' => $data['quotation_id'] ?? null,
                'contract_id' => $data['contract_id'] ?? null,
                'project_id' => $data['project_id'] ?? null,
                'subscription_id' => $data['subscription_id'] ?? null,
                'currency' => $currency,
                'issue_date' => $data['issue_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'payment_instructions' => $data['payment_instructions'] ?? null,
                'created_by' => $actor->id,
            ]);
            foreach ($prepared as $line) {
                FinanceInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'service_id' => $line['item']['service_id'] ?? null,
                    'package_id' => $line['item']['package_id'] ?? null,
                    'description' => $line['item']['description'],
                    'quantity' => $line['item']['quantity'] ?? '1',
                    'unit_price' => $line['item']['unit_price'] ?? '0',
                    'discount_amount' => $line['lineDiscount'],
                    'tax_amount' => $line['lineTax'],
                    'total' => $line['lineTotal'],
                ]);
            }

            return $invoice->load('items');
        });
    }

    public function issue(FinanceInvoice $invoice): FinanceInvoice
    {
        return DB::transaction(function () use ($invoice): FinanceInvoice {
            $invoice = FinanceInvoice::query()->lockForUpdate()->with('items')->findOrFail($invoice->id);
            if ($invoice->status === 'issued') {
                return $invoice;
            }
            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages(['invoice' => 'Only draft invoices can be issued.']);
            }
            $invoice->update(['status' => 'issued', 'issue_date' => $invoice->issue_date ?? now()->toDateString(), 'issued_at' => now(), 'billing_snapshot' => ['number' => $invoice->number, 'currency' => $invoice->currency, 'subtotal' => (string) $invoice->subtotal, 'discount_amount' => (string) $invoice->discount_amount, 'tax_amount' => (string) $invoice->tax_amount, 'total' => (string) $invoice->total, 'items' => $invoice->items->toArray()]]);

            return $invoice->fresh('items');
        });
    }

    public function allocate(FinancePayment $payment, FinanceInvoice $invoice, string $amount, User $actor): FinancePaymentAllocation
    {
        return DB::transaction(function () use ($payment, $invoice, $amount, $actor): FinancePaymentAllocation {
            $payment = FinancePayment::query()->lockForUpdate()->findOrFail($payment->id);
            $invoice = FinanceInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($payment->status !== 'confirmed') {
                throw ValidationException::withMessages(['payment' => 'Only confirmed payments can be allocated.']);
            }
            if ($payment->currency !== $invoice->currency) {
                throw ValidationException::withMessages(['currency' => 'Payment and invoice currencies must match.']);
            }
            $allocated = (string) FinancePaymentAllocation::where('payment_id', $payment->id)->sum('amount');
            $available = $this->money->subtract((string) $payment->amount, $allocated);
            $outstanding = $this->money->subtract($this->money->add((string) $invoice->total, '0'), $this->money->add((string) $invoice->paid_amount, (string) $invoice->credit_amount));
            if ($this->money->compare($amount, '0') <= 0 || $this->money->compare($amount, $available) > 0 || $this->money->compare($amount, $outstanding) > 0) {
                throw ValidationException::withMessages(['amount' => 'Allocation exceeds the available payment or invoice balance.']);
            }
            $allocation = FinancePaymentAllocation::create(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount' => $this->money->normalize($amount), 'allocated_by' => $actor->id]);
            $paid = $this->money->add((string) $invoice->paid_amount, $amount);
            $newOutstanding = $this->money->subtract((string) $invoice->total, $this->money->add($paid, (string) $invoice->credit_amount));
            $invoice->update(['paid_amount' => $paid, 'status' => $this->money->compare($newOutstanding, '0') <= 0 ? 'paid' : 'partially_paid']);

            return $allocation;
        });
    }

    public function confirm(FinancePayment $payment, User $actor): FinancePayment
    {
        return DB::transaction(function () use ($payment, $actor): FinancePayment {
            $payment = FinancePayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'confirmed') {
                return $payment;
            }
            if (in_array($payment->status, ['cancelled', 'failed'], true)) {
                throw ValidationException::withMessages(['payment' => 'This payment cannot be confirmed.']);
            }
            $payment->update(['status' => 'confirmed', 'confirmed_at' => now(), 'verified_by' => $actor->id]);
            FinanceTransaction::create(['transaction_type' => 'payment_confirmed', 'direction' => 'in', 'reference_type' => FinancePayment::class, 'reference_id' => $payment->id, 'amount' => $payment->amount, 'currency' => $payment->currency, 'occurred_at' => now(), 'created_by' => $actor->id]);
            FinanceReceipt::firstOrCreate(['payment_id' => $payment->id], ['number' => $this->nextNumber('RCT'), 'amount' => $payment->amount, 'currency' => $payment->currency, 'issued_at' => now(), 'snapshot' => ['reference' => $payment->reference, 'amount' => (string) $payment->amount, 'currency' => $payment->currency]]);

            return $payment->fresh();
        });
    }

    private function nextNumber(string $prefix): string
    {
        $year = (int) Carbon::now()->format('Y');
        $sequence = DB::table('finance_invoice_sequences')->where('document_type', strtolower($prefix))->where('prefix', $prefix)->where('year', $year)->lockForUpdate()->first();
        if (! $sequence) {
            DB::table('finance_invoice_sequences')->insert(['document_type' => strtolower($prefix), 'prefix' => $prefix, 'year' => $year, 'next_number' => 2, 'created_at' => now(), 'updated_at' => now()]);

            return sprintf('%s-%d-0001', $prefix, $year);
        }
        DB::table('finance_invoice_sequences')->where('id', $sequence->id)->update(['next_number' => $sequence->next_number + 1, 'updated_at' => now()]);

        return sprintf('%s-%d-%04d', $prefix, $year, $sequence->next_number);
    }
}
