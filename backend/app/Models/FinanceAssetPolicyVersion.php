<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAssetPolicyVersion extends Model
{
    protected $table = 'finance_asset_policy_versions';
    protected $guarded = [];
    protected $casts = ['useful_life_months' => 'integer', 'residual_value' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date', 'approved_at' => 'datetime'];

    public function category(): BelongsTo { return $this->belongsTo(FinanceAssetCategory::class, 'category_id'); }
}
