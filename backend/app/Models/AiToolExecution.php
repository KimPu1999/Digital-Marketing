<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiToolExecution extends Model
{
    protected $fillable = ['ai_agent_run_id', 'approved_by', 'tool_name', 'input', 'output', 'status', 'denial_reason', 'executed_at'];

    protected $casts = ['input' => 'array', 'output' => 'array', 'executed_at' => 'datetime'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiAgentRun::class, 'ai_agent_run_id');
    }
}
