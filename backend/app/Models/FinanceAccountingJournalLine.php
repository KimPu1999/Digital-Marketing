<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAccountingJournalLine extends Model
{
    protected $table = 'finance_accounting_journal_lines';
    protected $guarded = [];
    protected $casts = ['debit' => 'decimal:2', 'credit' => 'decimal:2', 'exchange_rate' => 'decimal:8', 'base_debit' => 'decimal:2', 'base_credit' => 'decimal:2'];

    public function journal(): BelongsTo { return $this->belongsTo(FinanceAccountingJournal::class, 'journal_id'); }
    public function account(): BelongsTo { return $this->belongsTo(FinanceAccountingAccount::class, 'account_id'); }
}
