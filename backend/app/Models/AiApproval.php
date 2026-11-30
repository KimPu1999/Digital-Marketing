<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiApproval extends Model
{
    protected $fillable = ['requested_by', 'reviewed_by', 'action_type', 'resource_type', 'resource_id', 'payload', 'payload_hash', 'status', 'expires_at', 'reviewed_at', 'decision_note'];

    protected $casts = ['payload' => 'array', 'expires_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
