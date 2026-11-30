<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceSubscriptionItem extends Model
{
    protected $table = 'finance_subscription_items';

    protected $guarded = [];

    protected $casts = ['quantity' => 'decimal:4', 'unit_price' => 'decimal:2'];
}
