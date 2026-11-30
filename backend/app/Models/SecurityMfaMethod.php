<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityMfaMethod extends Model
{
    protected $guarded = [];

    protected $hidden = ['secret_encrypted'];

    protected $casts = ['secret_encrypted' => 'encrypted', 'confirmed_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
