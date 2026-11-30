<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiPromptTemplate extends Model
{
    protected $fillable = ['created_by', 'slug', 'name', 'feature', 'version', 'system_instructions', 'template', 'schema', 'is_active'];

    protected $casts = ['schema' => 'array', 'is_active' => 'boolean'];
}
