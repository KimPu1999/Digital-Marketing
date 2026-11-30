<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceRefund extends Model
{
    protected $table = 'finance_refunds';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'processed_at' => 'datetime'];
}
