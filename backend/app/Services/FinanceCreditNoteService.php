<?php

namespace App\Services;

use App\Models\FinanceCreditNote;
use App\Models\FinanceInvoice;
use App\Models\FinanceInvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinanceCreditNoteService
{
    public function __construct(private readonly FinanceMoney $money) {}

    /** @param array<string, mixed> $data */
    public function createDraft(FinanceInvoice $invoice, array $data, User $actor): FinanceCreditNote
    {
        return DB::transaction(function () use ($invoice, $data, $actor): FinanceCreditNote {
            $invoice = FinanceInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === 'void' || $invoice->status === 'draft') {
                throw ValidationException::withMessages(['invoice' => 'Only an issued invoice can receive a credit note.']);
            }
            $currency = strtoupper((string) ($data['currency'] ?? $invoice->currency));
            if ($currency !== $invoice->currency) {
                throw ValidationException::withMessages(['currency' => 'Credit note currency must match the original invoice.']);
            }
            $amount = $this->eligibleAmount($invoice, (string) ($data['amount'] ?? '0'));
            if ($this->money->compare($amount, '0') <= 0) {
                throw ValidationException::withMessages(['amount' => 'Credit amount exceeds the remaining eligible invoice balance.']);
            }

            $note = FinanceCreditNote::create([
                'number' => 'CND-'.now()->format('YmdHis').'-'.str()->upper(str()->random(6)),
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'draft',
                'reason' => $data['reason'] ?? null,
                'snapshot' => ['invoice_number' => $invoice->number, 'currency' => $invoice->currency, 'amount' => $amount, 'reason' => $data['reason'] ?? null],
                'created_by' => $actor->id,
                'version' => 1,
            ]);
            $itemTotal = '0';
            foreach ($data['items'] ?? [] as $item) {
                $invoiceItem = FinanceInvoiceItem::where('invoice_id', $invoice->id)->findOrFail($item['invoice_item_id']);
                $lineAmount = $this->money->normalize((string) $item['total']);
                if ($this->money->compare($lineAmount, '0') <= 0) {
                    throw ValidationException::withMessages(['items' => 'Credit note item amounts must be positive.']);
                }
                FinanceCreditNote::query()->findOrFail($note->id)->items()->create([
                    'invoice_item_id' => $invoiceItem->id,
                    'description' => $invoiceItem->description,
                    'quantity' => $item['quantity'] ?? $invoiceItem->quantity,
                    'unit_price' => $invoiceItem->unit_price,
                    'tax_amount' => $invoiceItem->tax_amount,
                    'total' => $lineAmount,
                ]);
                $itemTotal = $this->money->add($itemTotal, $lineAmount);
            }
            if ($itemTotal !== '0' && $this->money->compare($itemTotal, $amount) !== 0) {
                throw ValidationException::withMessages(['items' => 'Credit note line totals must equal the credit note amount.']);
            }

            return $note->load('items', 'invoice');
        });
    }

    public function submit(FinanceCreditNote $note): FinanceCreditNote
    {
        if ($note->status !== 'draft') throw ValidationException::withMessages(['status' => 'Only draft credit notes can be submitted.']);
        $note->update(['status' => 'pending_review', 'submitted_at' => now(), 'version' => $note->version + 1]);
        return $note->fresh('items', 'invoice');
    }

    public function approve(FinanceCreditNote $note, User $actor): FinanceCreditNote
    {
        return DB::transaction(function () use ($note, $actor): FinanceCreditNote {
            $note = FinanceCreditNote::query()->lockForUpdate()->findOrFail($note->id);
            if ($note->status !== 'pending_review') throw ValidationException::withMessages(['status' => 'Only pending credit notes can be approved.']);
            $invoice = FinanceInvoice::query()->lockForUpdate()->findOrFail($note->invoice_id);
            $this->eligibleAmount($invoice, (string) $note->amount);
            $note->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'version' => $note->version + 1]);
            return $note->fresh('items', 'invoice');
        });
    }

    public function issue(FinanceCreditNote $note, User $actor): FinanceCreditNote
    {
        return DB::transaction(function () use ($note, $actor): FinanceCreditNote {
            $note = FinanceCreditNote::query()->lockForUpdate()->findOrFail($note->id);
            if ($note->status === 'issued') return $note->fresh('items', 'invoice');
            if ($note->status !== 'approved') throw ValidationException::withMessages(['status' => 'Only approved credit notes can be issued.']);
            $invoice = FinanceInvoice::query()->lockForUpdate()->findOrFail($note->invoice_id);
            $this->eligibleAmount($invoice, (string) $note->amount);
            $credit = $this->money->add((string) $invoice->credit_amount, (string) $note->amount);
            $balance = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->paid_amount, $credit));
            $invoice->update(['credit_amount' => $credit, 'status' => $this->money->compare($balance, '0') <= 0 ? 'paid' : ($this->money->compare((string) $invoice->paid_amount, '0') > 0 ? 'partially_paid' : 'issued')]);
            $note->update(['status' => 'issued', 'issued_at' => now()->toDateString(), 'issued_by' => $actor->id, 'client_visible' => true, 'snapshot' => ['invoice_number' => $invoice->number, 'invoice_total' => (string) $invoice->total, 'credit_amount' => (string) $note->amount, 'currency' => $note->currency, 'reason' => $note->reason]]);
            return $note->fresh('items', 'invoice');
        });
    }

    private function eligibleAmount(FinanceInvoice $invoice, string $requested): string
    {
        $issued = (string) FinanceCreditNote::where('invoice_id', $invoice->id)->where('status', 'issued')->sum('amount');
        $remaining = $this->money->subtract((string) $invoice->total, $this->money->add((string) $invoice->credit_amount, $issued));
        if ($this->money->compare($requested, '0') <= 0 || $this->money->compare($requested, $remaining) > 0) {
            throw ValidationException::withMessages(['amount' => 'Credit amount exceeds the remaining eligible invoice balance.']);
        }
        return $this->money->normalize($requested);
    }
}
