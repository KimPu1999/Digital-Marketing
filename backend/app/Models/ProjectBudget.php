<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectBudget extends Model
{
    protected $guarded = [];

    protected $casts = ['original_budget' => 'decimal:2', 'revised_budget' => 'decimal:2', 'estimated_labor_cost' => 'decimal:2', 'approved_actual_labor_cost' => 'decimal:2', 'estimated_expense_cost' => 'decimal:2', 'approved_actual_expense_cost' => 'decimal:2', 'committed_cost' => 'decimal:2'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProjectBudgetRevision::class);
    }
}
