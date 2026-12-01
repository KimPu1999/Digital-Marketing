<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceIntercompanyTransaction extends Model
{
    protected $table = 'finance_intercompany_transactions';
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'accounting_date' => 'date', 'metadata' => 'array', 'approved_at' => 'datetime'];
    public function sourceEntity(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'source_entity_id'); }
    public function counterpartyEntity(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'counterparty_entity_id'); }
    public function agreement(): BelongsTo { return $this->belongsTo(FinanceIntercompanyAgreement::class, 'agreement_id'); }
}
