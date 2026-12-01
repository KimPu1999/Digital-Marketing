<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAccountingAccount extends Model
{
    protected $table = 'finance_accounting_accounts';
    protected $guarded = [];
    protected $casts = ['posting_allowed' => 'boolean', 'control_account' => 'boolean', 'effective_from' => 'date'];

    public function book(): BelongsTo { return $this->belongsTo(FinanceAccountingBook::class, 'book_id'); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
}
