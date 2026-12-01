<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeteredUsageRecord extends Model
{
    protected $guarded = [];
    protected $casts = ['quantity' => 'decimal:4', 'metadata' => 'array', 'period_start' => 'date', 'period_end' => 'date'];
}
