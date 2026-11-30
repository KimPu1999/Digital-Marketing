<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityMfaRecoveryCode extends Model
{
    protected $guarded = [];

    protected $hidden = ['code_hash'];

    protected $casts = ['used_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
