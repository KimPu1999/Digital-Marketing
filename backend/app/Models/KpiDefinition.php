<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiDefinition extends Model
{
    protected $guarded = [];

    protected $casts = ['dimensions' => 'array', 'is_active' => 'boolean'];

    public function targets(): HasMany
    {
        return $this->hasMany(KpiTarget::class);
    }
}
