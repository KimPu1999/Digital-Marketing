<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecoveryDrill extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    public function plan(): BelongsTo { return $this->belongsTo(DisasterRecoveryPlan::class, 'disaster_recovery_plan_id'); }
}
