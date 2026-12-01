<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAssetAssignment extends Model
{
    protected $table = 'finance_asset_assignments';
    protected $guarded = [];
    protected $casts = ['assigned_at' => 'date', 'expected_return_at' => 'date', 'returned_at' => 'date'];

    public function asset(): BelongsTo { return $this->belongsTo(FinanceFixedAsset::class, 'asset_id'); }
    public function custodian(): BelongsTo { return $this->belongsTo(User::class, 'custodian_id'); }
}
