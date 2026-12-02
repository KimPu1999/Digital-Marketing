<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResourceDefinition extends Model
{
    protected $guarded = [];
    protected $casts = ['unlimited_allowed' => 'boolean', 'warning_threshold' => 'integer'];
}
