<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceFixedAsset extends Model
{
    protected $table = 'finance_fixed_assets';
    protected $guarded = [];
    protected $casts = [
        'acquisition_date' => 'date',
        'available_for_use_date' => 'date',
        'warranty_expires_at' => 'date',
        'acquisition_cost' => 'decimal:2',
        'capitalized_cost' => 'decimal:2',
        'residual_value' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'accumulated_impairment' => 'decimal:2',
        'capitalized_at' => 'datetime',
    ];

    public function category(): BelongsTo { return $this->belongsTo(FinanceAssetCategory::class, 'category_id'); }
    public function policyVersion(): BelongsTo { return $this->belongsTo(FinanceAssetPolicyVersion::class, 'policy_version_id'); }
    public function custodian(): BelongsTo { return $this->belongsTo(User::class, 'custodian_id'); }
    public function assignments(): HasMany { return $this->hasMany(FinanceAssetAssignment::class, 'asset_id'); }
    public function depreciationOccurrences(): HasMany { return $this->hasMany(FinanceAssetDepreciationOccurrence::class, 'asset_id'); }
}
