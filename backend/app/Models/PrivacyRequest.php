<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivacyRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'due_at' => 'datetime', 'completed_at' => 'datetime'];
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requester_id'); }
}
