<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class FinancePlanningBudget extends Model
{
    protected $table = 'finance_planning_budgets';

    protected $guarded = [];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'activated_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(FinancePlanningBudgetLine::class, 'budget_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(FinancePlanningBudgetRevision::class, 'budget_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
