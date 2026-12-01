<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralEvent extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'occurred_at' => 'datetime'];
}
