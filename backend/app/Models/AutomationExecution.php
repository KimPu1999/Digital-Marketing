<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationExecution extends Model
{
    protected $guarded = [];

    protected $casts = ['context' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(AutomationWorkflow::class, 'automation_workflow_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(AutomationRunStep::class, 'automation_execution_id');
    }
}
