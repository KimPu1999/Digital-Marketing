<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingIntegration extends Model
{
    protected $guarded = [];

    protected $casts = ['granted_permissions' => 'array', 'token_expires_at' => 'datetime', 'last_synced_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(MarketingSyncLog::class);
    }
}
