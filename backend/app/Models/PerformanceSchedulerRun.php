<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceSchedulerRun extends Model
{
    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime', 'duration_ms' => 'float'];
}
