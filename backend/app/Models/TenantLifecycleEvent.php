<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantLifecycleEvent extends Model
{
    protected $guarded = [];
    protected $casts = ['impact_snapshot' => 'array', 'effective_at' => 'datetime'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
