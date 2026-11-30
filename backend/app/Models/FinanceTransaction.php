<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceTransaction extends Model
{
    protected $table = 'finance_transactions';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'occurred_at' => 'datetime', 'metadata' => 'array'];
}
