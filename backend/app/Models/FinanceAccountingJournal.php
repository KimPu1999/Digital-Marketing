<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAccountingJournal extends Model
{
    protected $table = 'finance_accounting_journals';
    protected $guarded = [];
    protected $casts = ['entry_date' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'posted_at' => 'datetime'];

    public function book(): BelongsTo { return $this->belongsTo(FinanceAccountingBook::class, 'book_id'); }
    public function period(): BelongsTo { return $this->belongsTo(FinanceAccountingPeriod::class, 'period_id'); }
    public function lines(): HasMany { return $this->hasMany(FinanceAccountingJournalLine::class, 'journal_id'); }
}
