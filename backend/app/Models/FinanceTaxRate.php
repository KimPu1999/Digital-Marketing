<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceTaxRate extends Model
{
    protected $table = 'finance_tax_rates';

    protected $guarded = [];

    protected $casts = ['rate' => 'decimal:4', 'is_inclusive' => 'boolean', 'is_active' => 'boolean', 'effective_from' => 'date', 'effective_to' => 'date'];
}
