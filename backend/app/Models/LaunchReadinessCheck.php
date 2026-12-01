<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaunchReadinessCheck extends Model
{
    protected $guarded = [];
    protected $casts = ['blocking' => 'boolean', 'verified_at' => 'datetime'];
}
