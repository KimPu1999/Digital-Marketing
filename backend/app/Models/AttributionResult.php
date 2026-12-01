<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttributionResult extends Model
{
    protected $guarded = [];

    protected $casts = ['credit' => 'decimal:8', 'metadata' => 'array'];
}
