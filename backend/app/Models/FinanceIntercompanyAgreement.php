<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceIntercompanyAgreement extends Model
{
    protected $table = 'finance_intercompany_agreements';
    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date', 'review_flags' => 'array', 'approved_at' => 'datetime'];
    public function provider(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'provider_entity_id'); }
    public function recipient(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'recipient_entity_id'); }
    public function transactions(): HasMany { return $this->hasMany(FinanceIntercompanyTransaction::class, 'agreement_id'); }
}
