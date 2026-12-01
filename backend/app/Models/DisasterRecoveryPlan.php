<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisasterRecoveryPlan extends Model
{
    protected $guarded = [];
    protected $casts = ['last_reviewed_at' => 'datetime', 'next_review_at' => 'datetime'];
    public function drills(): HasMany { return $this->hasMany(RecoveryDrill::class); }
}
