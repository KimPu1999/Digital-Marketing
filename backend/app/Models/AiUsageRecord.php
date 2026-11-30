<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageRecord extends Model
{
    protected $fillable = ['ai_generation_id', 'user_id', 'client_id', 'provider', 'model', 'feature', 'request_id', 'input_tokens', 'output_tokens', 'estimated_cost', 'currency', 'status', 'duration_ms', 'metadata'];

    protected $casts = ['estimated_cost' => 'decimal:8', 'metadata' => 'array'];

    public function generation(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }
}
