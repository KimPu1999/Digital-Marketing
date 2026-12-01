<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplianceControl extends Model
{
    protected $guarded = [];
    protected $casts = ['evidence_required' => 'boolean', 'due_at' => 'datetime'];
    public function evidence(): HasMany { return $this->hasMany(ComplianceEvidence::class); }
}
