<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionRecord extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'rate' => 'decimal:4', 'calculation_snapshot' => 'array'];
}
