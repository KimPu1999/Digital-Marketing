<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityRisk extends Model
{
    protected $guarded = [];
    protected $casts = ['due_at' => 'datetime'];
}
