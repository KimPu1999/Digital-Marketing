<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityAccessReview extends Model
{
    protected $guarded = [];

    protected $casts = ['due_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SecurityAccessReviewItem::class);
    }
}
