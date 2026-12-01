<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationWorkflow extends Model
{
    protected $guarded = [];

    protected $casts = ['trigger' => 'array', 'steps' => 'array', 'published_at' => 'datetime', 'paused_at' => 'datetime', 'archived_at' => 'datetime', 'last_validated_at' => 'datetime'];

    public function executions(): HasMany
    {
        return $this->hasMany(AutomationExecution::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(AutomationVersion::class, 'automation_workflow_id');
    }

    public function runSteps(): HasMany
    {
        return $this->hasManyThrough(AutomationRunStep::class, AutomationExecution::class, 'automation_workflow_id', 'automation_execution_id');
    }
}
