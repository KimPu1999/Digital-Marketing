<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceContract extends Model
{
    use SoftDeletes;

    protected $table = 'finance_contracts';

    protected $guarded = [];

    protected $casts = ['approved_amount' => 'decimal:2', 'starts_at' => 'date', 'ends_at' => 'date', 'accepted_at' => 'datetime'];
}
