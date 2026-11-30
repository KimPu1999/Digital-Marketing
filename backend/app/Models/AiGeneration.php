<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AiGeneration extends Model
{
    protected $fillable = ['user_id', 'client_id', 'ai_conversation_id', 'feature', 'provider', 'model', 'request_id', 'idempotency_key', 'status', 'prompt_hash', 'input_excerpt', 'output', 'input_tokens', 'output_tokens', 'estimated_cost', 'currency', 'duration_ms', 'error_code', 'error_message', 'metadata'];

    protected $casts = ['metadata' => 'array', 'estimated_cost' => 'decimal:8'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    public function usage(): HasOne
    {
        return $this->hasOne(AiUsageRecord::class);
    }
}
