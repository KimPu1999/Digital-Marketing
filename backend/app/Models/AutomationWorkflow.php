<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationWorkflow extends Model
{
    protected $guarded = [];

    protected $casts = ['trigger' => 'array', 'steps' => 'array'];

    public function executions(): HasMany
    {
        return $this->hasMany(AutomationExecution::class);
    }
}
