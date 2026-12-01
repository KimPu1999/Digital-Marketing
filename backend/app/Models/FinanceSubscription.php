<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceSubscription extends Model
{
    protected $table = 'finance_subscriptions';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'trial_days' => 'integer', 'client_visible' => 'boolean', 'starts_at' => 'date', 'next_billing_at' => 'date', 'ends_at' => 'date', 'cancel_at' => 'date', 'cancelled_at' => 'datetime', 'metadata' => 'array'];

    public function items(): HasMany
    {
        return $this->hasMany(FinanceSubscriptionItem::class, 'subscription_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
