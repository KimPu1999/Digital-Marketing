<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancePaymentAllocation extends Model
{
    protected $table = 'finance_payment_allocations';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2'];
}
