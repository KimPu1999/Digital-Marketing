<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantDomain extends Model
{
    protected $guarded = [];
    protected $hidden = ['verification_token_hash'];
    protected $casts = ['verified_at' => 'datetime', 'activated_at' => 'datetime', 'disconnected_at' => 'datetime', 'last_checked_at' => 'datetime', 'is_primary' => 'boolean', 'configuration_version' => 'integer'];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
