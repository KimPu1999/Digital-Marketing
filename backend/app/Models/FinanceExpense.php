<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceExpense extends Model
{
    protected $table = 'finance_expenses';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'net_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'expense_date' => 'date', 'approved_at' => 'datetime', 'submitted_at' => 'datetime', 'recognized_at' => 'datetime', 'paid_at' => 'datetime'];

    public function category(): BelongsTo { return $this->belongsTo(FinanceExpenseCategory::class, 'category_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(FinanceVendor::class, 'vendor_id'); }
}
