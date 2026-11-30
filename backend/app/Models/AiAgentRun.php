<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgentRun extends Model
{
    protected $fillable = ['ai_agent_id', 'user_id', 'status', 'idempotency_key', 'input', 'output', 'error_message', 'started_at', 'completed_at'];

    protected $casts = ['input' => 'array', 'output' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agent_id');
    }

    public function toolExecutions(): HasMany
    {
        return $this->hasMany(AiToolExecution::class);
    }
}
