<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecuritySession extends Model
{
    protected $guarded = [];

    protected $casts = ['last_activity' => 'datetime', 'revoked_at' => 'datetime'];

    protected $hidden = ['session_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
