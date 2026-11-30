<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceWebVital extends Model
{
    protected $guarded = [];

    protected $casts = ['lcp_ms' => 'float', 'inp_ms' => 'float', 'cls' => 'float', 'occurred_at' => 'datetime'];
}
