<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantDomain extends Model
{
    protected $guarded = [];
    protected $hidden = ['verification_token_hash'];
    protected $casts = ['verified_at' => 'datetime', 'activated_at' => 'datetime'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
