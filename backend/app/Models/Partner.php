<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'approved_at' => 'datetime'];
    public function referralLinks(): HasMany { return $this->hasMany(ReferralLink::class); }
}
