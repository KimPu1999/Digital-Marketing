<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerformanceAlertRule extends Model
{
    protected $guarded = [];

    protected $casts = ['threshold' => 'float', 'enabled' => 'boolean', 'recipients' => 'array'];

    public function events(): HasMany
    {
        return $this->hasMany(PerformanceAlertEvent::class);
    }
}
