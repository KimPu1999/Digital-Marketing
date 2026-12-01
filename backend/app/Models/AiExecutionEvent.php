<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiExecutionEvent extends Model
{
    protected $fillable = ['ai_agent_run_id', 'user_id', 'event_type', 'status', 'metadata'];
    protected $casts = ['metadata' => 'array'];
}
