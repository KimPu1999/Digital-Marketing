<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityApiCredential extends Model
{
    protected $guarded = [];
    protected $hidden = ['token_hash'];
    protected $casts = ['scopes' => 'array', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
