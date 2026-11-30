<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityAccessReviewItem extends Model
{
    protected $guarded = [];

    protected $casts = ['decided_at' => 'datetime'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(SecurityAccessReview::class, 'security_access_review_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
