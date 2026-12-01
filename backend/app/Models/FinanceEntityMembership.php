<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceEntityMembership extends Model
{
    protected $table = 'finance_entity_memberships';
    protected $guarded = [];
    public function entity(): BelongsTo { return $this->belongsTo(FinanceLegalEntity::class, 'entity_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
