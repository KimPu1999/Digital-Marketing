<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceGroupAccount extends Model
{
    protected $table = 'finance_group_accounts';
    protected $guarded = [];
    protected $casts = ['elimination_eligible' => 'boolean', 'effective_from' => 'date'];
    public function group(): BelongsTo { return $this->belongsTo(FinanceReportingGroup::class, 'reporting_group_id'); }
}
