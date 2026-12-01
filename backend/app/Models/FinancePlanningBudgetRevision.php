<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class FinancePlanningBudgetRevision extends Model
{
    protected $table = 'finance_planning_budget_revisions';

    protected $guarded = [];

    protected $casts = ['total_amount' => 'decimal:2'];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(FinancePlanningBudget::class, 'budget_id');
    }
}
