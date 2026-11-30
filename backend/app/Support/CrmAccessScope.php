<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class CrmAccessScope
{
    public static function apply(Builder $query, User $user, string $resource): Builder
    {
        if (! $user->hasRole('sales-representative')) return $query;
        $id = $user->getKey();
        return match ($resource) {
            'leads' => $query->where('assigned_to', $id),
            'deals' => $query->where('owner_id', $id),
            'follow-ups', 'consultations' => $query->where('assigned_to', $id),
            'activities' => $query->where('assigned_to', $id),
            'communications', 'notes' => $query->where('user_id', $id),
            'clients', 'companies' => $query->where('account_manager_id', $id),
            'contacts' => $query->where(fn (Builder $scope) => $scope->whereHas('client', fn (Builder $client) => $client->where('account_manager_id', $id))->orWhereHas('company', fn (Builder $company) => $company->where('account_manager_id', $id))),
            default => $query,
        };
    }
}
