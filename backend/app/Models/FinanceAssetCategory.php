<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAssetCategory extends Model
{
    protected $table = 'finance_asset_categories';
    protected $guarded = [];
    protected $casts = ['capitalization_threshold' => 'decimal:2', 'default_residual_value' => 'decimal:2'];

    public function policyVersions(): HasMany { return $this->hasMany(FinanceAssetPolicyVersion::class, 'category_id'); }
    public function assets(): HasMany { return $this->hasMany(FinanceFixedAsset::class, 'category_id'); }
}
