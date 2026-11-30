<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceExchangeRate extends Model
{
    protected $table = 'finance_exchange_rates';

    protected $guarded = [];

    protected $casts = ['rate' => 'decimal:10', 'effective_date' => 'date'];
}
