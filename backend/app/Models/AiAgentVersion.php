<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentVersion extends Model
{
    protected $fillable = ['ai_agent_id', 'created_by', 'version', 'configuration', 'status', 'change_note', 'published_at'];
    protected $casts = ['configuration' => 'array', 'published_at' => 'datetime'];
    public function agent(): BelongsTo { return $this->belongsTo(AiAgent::class, 'ai_agent_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
