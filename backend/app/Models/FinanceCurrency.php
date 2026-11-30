<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceCurrency extends Model
{
    protected $table = 'finance_currencies';

    protected $guarded = [];

    protected $casts = ['decimal_precision' => 'integer', 'is_active' => 'boolean', 'is_default' => 'boolean'];
}
