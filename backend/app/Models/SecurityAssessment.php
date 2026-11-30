<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityAssessment extends Model
{
    protected $guarded = [];

    protected $casts = ['assessed_at' => 'datetime', 'next_due_at' => 'datetime'];
}
