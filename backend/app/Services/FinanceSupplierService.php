<?php

namespace App\Services;

use App\Models\FinanceVendor;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class FinanceSupplierService
{
    public function create(array $data): FinanceVendor
    {
        $this->guardDuplicate($data['name'], $data['email'] ?? null);
        return FinanceVendor::create([...$data, 'reference' => $data['reference'] ?? $this->reference(), 'legal_name' => $data['legal_name'] ?? $data['name'], 'status' => $data['status'] ?? 'active', 'onboarding_status' => $data['onboarding_status'] ?? 'draft'])->refresh();
    }

    public function update(FinanceVendor $vendor, array $data): FinanceVendor
    {
        if (isset($data['name']) || array_key_exists('email', $data)) $this->guardDuplicate($data['name'] ?? $vendor->name, $data['email'] ?? $vendor->email, $vendor->id);
        if ($vendor->archived_at) throw ValidationException::withMessages(['status' => 'Archived suppliers cannot be edited.']);
        $vendor->fill($data);
        $vendor->save();
        return $vendor->refresh();
    }

    public function transition(FinanceVendor $vendor, string $status, ?User $actor = null, ?string $notes = null): FinanceVendor
    {
        if (! in_array($status, ['draft', 'pending_verification', 'approved', 'suspended', 'archived'], true)) throw ValidationException::withMessages(['onboarding_status' => 'Unsupported supplier onboarding status.']);
        if ($vendor->archived_at && $status !== 'archived') throw ValidationException::withMessages(['onboarding_status' => 'Archived suppliers cannot be reactivated.']);
        $vendor->onboarding_status = $status;
        $vendor->status = $status === 'suspended' ? 'suspended' : ($status === 'archived' ? 'archived' : 'active');
        $vendor->verification_notes = $notes ?? $vendor->verification_notes;
        $vendor->verified_at = $status === 'approved' ? now() : $vendor->verified_at;
        $vendor->verified_by = $status === 'approved' ? $actor?->id : $vendor->verified_by;
        $vendor->suspended_at = $status === 'suspended' ? now() : ($status === 'approved' ? null : $vendor->suspended_at);
        $vendor->archived_at = $status === 'archived' ? now() : $vendor->archived_at;
        $vendor->save();
        return $vendor->refresh();
    }

    private function guardDuplicate(string $name, ?string $email, ?int $ignoreId = null): void
    {
        $query = FinanceVendor::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])->when($ignoreId, fn ($builder) => $builder->where('id', '!=', $ignoreId));
        if ($email) $query->orWhereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))]);
        if ($query->exists()) throw ValidationException::withMessages(['name' => 'A supplier with the same name or email already exists.']);
    }

    private function reference(): string
    {
        do { $reference = 'SUP-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)); } while (FinanceVendor::withTrashed()->where('reference', $reference)->exists());
        return $reference;
    }
}
