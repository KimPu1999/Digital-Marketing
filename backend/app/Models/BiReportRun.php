<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiReportRun extends Model
{
    protected $table = 'bi_report_runs';

    protected $guarded = [];

    protected $casts = ['result' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'expires_at' => 'datetime'];

    public function reportDefinition(): BelongsTo
    {
        return $this->belongsTo(BiReportDefinition::class, 'report_definition_id');
    }
}
