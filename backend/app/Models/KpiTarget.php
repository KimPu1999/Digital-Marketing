<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiTarget extends Model
{
    protected $guarded = [];

    protected $casts = ['target_value' => 'decimal:6', 'actual_value' => 'decimal:6', 'period_start' => 'date', 'period_end' => 'date', 'last_calculated_at' => 'datetime'];

    public function kpiDefinition(): BelongsTo
    {
        return $this->belongsTo(KpiDefinition::class);
    }
}
