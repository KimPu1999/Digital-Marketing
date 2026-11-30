<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiReportDefinition extends Model
{
    protected $table = 'bi_report_definitions';

    protected $guarded = [];

    protected $casts = ['configuration' => 'array', 'archived_at' => 'datetime'];

    public function runs(): HasMany
    {
        return $this->hasMany(BiReportRun::class, 'report_definition_id');
    }
}
