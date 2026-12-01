<?php

namespace App\Services;

use App\Models\FinanceBankAccount;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

final class FinanceBankAccountService
{
    public function create(array $data, User $actor): FinanceBankAccount
    {
        $accountNumber = $data['account_number'] ?? null;
        unset($data['account_number']);

        $account = FinanceBankAccount::create([
            ...$data,
            'reference' => $data['reference'] ?? $this->reference(),
            'account_number_encrypted' => $accountNumber ? Crypt::encryptString($accountNumber) : null,
            'masked_account_reference' => $accountNumber ? $this->mask($accountNumber) : null,
            'created_by' => $actor->id,
        ]);

        return $account->refresh();
    }

    public function transition(FinanceBankAccount $account, string $status): FinanceBankAccount
    {
        if (! in_array($status, ['active', 'inactive', 'archived'], true)) {
            throw ValidationException::withMessages(['status' => 'Unsupported bank account status.']);
        }
        if ($account->deleted_at || ($account->status === 'archived' && $status !== 'archived')) {
            throw ValidationException::withMessages(['status' => 'Archived bank accounts cannot be reactivated.']);
        }
        $account->status = $status;
        $account->save();
        return $account->refresh();
    }

    private function mask(string $value): string
    {
        $normalized = preg_replace('/\s+/', '', $value) ?: $value;
        return strlen($normalized) <= 4 ? str_repeat('*', strlen($normalized)) : str_repeat('*', max(0, strlen($normalized) - 4)).substr($normalized, -4);
    }

    private function reference(): string
    {
        do { $reference = 'BANK-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)); } while (FinanceBankAccount::withTrashed()->where('reference', $reference)->exists());
        return $reference;
    }
}
