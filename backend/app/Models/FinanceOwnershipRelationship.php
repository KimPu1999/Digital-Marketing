<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceOwnershipRelationship extends Model
{
    protected $table = 'finance_ownership_relationships';
    protected $guarded = [];
    protected $casts = ['ownership_percentage' => 'decimal:4', 'voting_percentage' => 'decimal:4', 'acquisition_date' => 'date', 'effective_from' => 'date', 'effective_to' => 'date', 'evidence' => 'array', 'approved_at' => 'datetime'];
    public function parent(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'parent_entity_id'); }
    public function investee(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'investee_entity_id'); }
}
