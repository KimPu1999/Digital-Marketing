<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceExpense extends Model
{
    protected $table = 'finance_expenses';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'expense_date' => 'date', 'approved_at' => 'datetime', 'paid_at' => 'datetime'];
}
