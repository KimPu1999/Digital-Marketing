<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttributionModel extends Model
{
    protected $guarded = [];

    protected $casts = ['configuration' => 'array', 'is_active' => 'boolean'];

    public function results(): HasMany
    {
        return $this->hasMany(AttributionResult::class);
    }
}
