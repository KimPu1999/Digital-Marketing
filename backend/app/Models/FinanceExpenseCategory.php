<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceExpenseCategory extends Model
{
    protected $table = 'finance_expense_categories';
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'receipt_required' => 'boolean', 'reimbursement_eligible' => 'boolean', 'archived_at' => 'datetime'];

    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
}
