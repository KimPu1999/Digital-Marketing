<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait AppliesCrmOwnerScope
{
    protected static function bootAppliesCrmOwnerScope(): void
    {
        static::addGlobalScope('crm_owner_access', function (Builder $query): void {
            if (! function_exists('request') || ! request()->is('api/admin/crm/*')) return;
            $user = Auth::user();
            if (! $user instanceof User || ! $user->hasRole('sales-representative')) return;
            $column = match ($query->getModel()->getTable()) {
                'leads', 'follow_ups', 'consultations', 'crm_activities', 'quote_requests' => 'assigned_to',
                'deals' => 'owner_id',
                'communications', 'crm_notes' => 'user_id',
                'clients', 'companies' => 'account_manager_id',
                'crm_quotations' => 'created_by',
                default => null,
            };
            if ($column) $query->where($query->getModel()->qualifyColumn($column), $user->getKey());
        });
    }
}
