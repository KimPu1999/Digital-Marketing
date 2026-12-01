<?php

namespace App\Services;

use App\Models\FinanceExpense;
use App\Models\FinanceExpenseCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinanceExpenseService
{
    public function __construct(private readonly FinanceMoney $money) {}

    /** @param array<string, mixed> $data */
    public function createDraft(array $data, User $actor): FinanceExpense
    {
        $net = $this->money->normalize((string) ($data['net_amount'] ?? $data['amount'] ?? '0'));
        $tax = $this->money->normalize((string) ($data['tax_amount'] ?? '0'));
        $amount = $this->money->add($net, $tax);
        if ($this->money->compare($amount, '0') <= 0) {
            throw ValidationException::withMessages(['amount' => 'Expense total must be greater than zero.']);
        }
        if (($data['payment_source'] ?? 'company_paid') === 'employee_paid' && empty($data['employee_id'])) {
            throw ValidationException::withMessages(['employee_id' => 'An employee is required for employee-paid expenses.']);
        }

        return FinanceExpense::create([
            'category_id' => $data['category_id'] ?? null,
            'vendor_id' => $data['vendor_id'] ?? null,
            'client_id' => $data['client_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'campaign_id' => $data['campaign_id'] ?? null,
            'created_by' => $actor->id,
            'employee_id' => $data['employee_id'] ?? null,
            'description' => $data['description'],
            'business_purpose' => $data['business_purpose'] ?? null,
            'net_amount' => $net,
            'tax_amount' => $tax,
            'amount' => $amount,
            'currency' => strtoupper((string) $data['currency']),
            'payment_source' => $data['payment_source'] ?? 'company_paid',
            'billable' => (bool) ($data['billable'] ?? false),
            'status' => 'draft',
            'expense_date' => $data['expense_date'],
            'notes' => $data['notes'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? null,
        ]);
    }

    public function submit(FinanceExpense $expense): FinanceExpense
    {
        if ($expense->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only draft expenses can be submitted.']);
        }
        $expense->update(['status' => 'submitted', 'submitted_at' => now(), 'version' => $expense->version + 1]);
        return $expense->fresh(['category', 'vendor']);
    }

    public function approve(FinanceExpense $expense, User $actor): FinanceExpense
    {
        return DB::transaction(function () use ($expense, $actor): FinanceExpense {
            $expense = FinanceExpense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->created_by === $actor->id) {
                throw ValidationException::withMessages(['approver' => 'The expense creator cannot approve their own expense.']);
            }
            if (! in_array($expense->status, ['submitted', 'under_review'], true)) {
                throw ValidationException::withMessages(['status' => 'Only submitted expenses can be approved.']);
            }
            $expense->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'version' => $expense->version + 1]);
            return $expense->fresh(['category', 'vendor']);
        });
    }

    public function createCategory(array $data): FinanceExpenseCategory
    {
        if (! empty($data['parent_id'])) {
            $parent = FinanceExpenseCategory::findOrFail($data['parent_id']);
            if ($parent->id === ($data['id'] ?? null)) {
                throw ValidationException::withMessages(['parent_id' => 'A category cannot be its own parent.']);
            }
        }
        return FinanceExpenseCategory::create($data + ['is_active' => true]);
    }
}
