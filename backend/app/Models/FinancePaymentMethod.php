<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancePaymentMethod extends Model
{
    protected $table = 'finance_payment_methods';

    protected $guarded = [];

    protected $casts = ['supported_currencies' => 'array', 'minimum_amount' => 'decimal:2', 'maximum_amount' => 'decimal:2', 'is_visible' => 'boolean', 'is_active' => 'boolean'];
}
