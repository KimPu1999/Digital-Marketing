<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAccountingBook extends Model
{
    protected $table = 'finance_accounting_books';
    protected $guarded = [];

    public function tenant(): BelongsTo { return $this->belongsTo(Client::class, 'client_id'); }

    public function periods(): HasMany { return $this->hasMany(FinanceAccountingPeriod::class, 'book_id'); }
    public function accounts(): HasMany { return $this->hasMany(FinanceAccountingAccount::class, 'book_id'); }
    public function journals(): HasMany { return $this->hasMany(FinanceAccountingJournal::class, 'book_id'); }
}
