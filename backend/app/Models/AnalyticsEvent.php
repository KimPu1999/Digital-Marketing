<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    protected $guarded = [];

    protected $casts = ['occurred_at' => 'datetime', 'processed_at' => 'datetime', 'properties' => 'array'];
}
