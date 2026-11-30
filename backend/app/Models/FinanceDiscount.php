<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceDiscount extends Model
{
    protected $table = 'finance_discounts';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:4', 'maximum_amount' => 'decimal:2', 'minimum_amount' => 'decimal:2', 'eligibility' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
}
