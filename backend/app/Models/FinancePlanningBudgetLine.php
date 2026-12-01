<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class FinancePlanningBudgetLine extends Model
{
    protected $table = 'finance_planning_budget_lines';

    protected $guarded = [];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'amount' => 'decimal:2',
    ];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(FinancePlanningBudget::class, 'budget_id');
    }
}
