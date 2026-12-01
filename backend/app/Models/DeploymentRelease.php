<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeploymentRelease extends Model
{
    protected $guarded = [];
    protected $casts = ['deployed_at' => 'datetime', 'verified_at' => 'datetime'];
}
