<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAccountingPeriod extends Model
{
    protected $table = 'finance_accounting_periods';
    protected $guarded = [];
    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'closed_at' => 'datetime'];

    public function book(): BelongsTo { return $this->belongsTo(FinanceAccountingBook::class, 'book_id'); }
}
