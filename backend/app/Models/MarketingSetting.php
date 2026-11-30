<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingSetting extends Model
{
    protected $guarded = [];

    protected $casts = ['value' => 'array'];
}
