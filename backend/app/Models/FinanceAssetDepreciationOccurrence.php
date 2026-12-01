<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAssetDepreciationOccurrence extends Model
{
    protected $table = 'finance_asset_depreciation_occurrences';
    protected $guarded = [];
    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'opening_carrying_amount' => 'decimal:2', 'depreciation_amount' => 'decimal:2', 'closing_carrying_amount' => 'decimal:2', 'calculation_snapshot' => 'array'];

    public function asset(): BelongsTo { return $this->belongsTo(FinanceFixedAsset::class, 'asset_id'); }
}
