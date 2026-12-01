<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceGroupAccountMapping extends Model
{
    protected $table = 'finance_group_account_mappings';
    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date', 'approved_at' => 'datetime'];
    public function group(): BelongsTo { return $this->belongsTo(FinanceReportingGroup::class, 'reporting_group_id'); }
    public function entity(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'entity_id'); }
    public function sourceAccount(): BelongsTo { return $this->belongsTo(FinanceAccountingAccount::class, 'source_account_id'); }
    public function groupAccount(): BelongsTo { return $this->belongsTo(FinanceGroupAccount::class, 'group_account_id'); }
}
