<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceReceipt extends Model
{
    protected $table = 'finance_receipts';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'issued_at' => 'datetime', 'snapshot' => 'array'];
}
