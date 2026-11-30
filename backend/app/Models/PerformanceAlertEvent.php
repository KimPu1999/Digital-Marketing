<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceAlertEvent extends Model
{
    protected $guarded = [];

    protected $casts = ['details' => 'array', 'triggered_at' => 'datetime', 'acknowledged_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(PerformanceAlertRule::class, 'performance_alert_rule_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
