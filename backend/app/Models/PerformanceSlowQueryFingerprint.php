<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceSlowQueryFingerprint extends Model
{
    protected $guarded = [];

    protected $casts = ['total_duration_ms' => 'float', 'average_duration_ms' => 'float', 'max_duration_ms' => 'float', 'last_duration_ms' => 'float', 'last_observed_at' => 'datetime'];
}
