<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceEvidence extends Model
{
    protected $guarded = [];
    protected $casts = ['collected_at' => 'datetime'];
    public function control(): BelongsTo { return $this->belongsTo(ComplianceControl::class, 'compliance_control_id'); }
}
