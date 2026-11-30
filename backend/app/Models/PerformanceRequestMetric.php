<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceRequestMetric extends Model
{
    protected $guarded = [];

    protected $casts = ['duration_ms' => 'float', 'occurred_at' => 'datetime'];
}
