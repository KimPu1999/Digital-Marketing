<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsSource extends Model
{
    protected $guarded = [];

    protected $casts = ['supported_metrics' => 'array', 'last_attempted_at' => 'datetime', 'last_successful_at' => 'datetime', 'available_from' => 'date', 'available_to' => 'date'];
}
