<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiToolDefinition extends Model
{
    protected $fillable = ['slug', 'name', 'risk_level', 'input_schema', 'capabilities', 'requires_approval', 'is_enabled'];
    protected $casts = ['input_schema' => 'array', 'capabilities' => 'array', 'requires_approval' => 'boolean', 'is_enabled' => 'boolean'];
}
