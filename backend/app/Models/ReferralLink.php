<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralLink extends Model
{
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime'];
    public function events(): HasMany { return $this->hasMany(ReferralEvent::class); }
}
