<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerTouchpoint extends Model
{
    protected $guarded = [];

    protected $casts = ['occurred_at' => 'datetime', 'metadata' => 'array'];
}
