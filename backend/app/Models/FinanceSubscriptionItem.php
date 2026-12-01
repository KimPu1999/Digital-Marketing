<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceSubscriptionItem extends Model
{
    protected $table = 'finance_subscription_items';

    protected $guarded = [];

    protected $casts = ['quantity' => 'decimal:4', 'unit_price' => 'decimal:2'];

    public function service(): BelongsTo { return $this->belongsTo(Service::class); }

    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
}
