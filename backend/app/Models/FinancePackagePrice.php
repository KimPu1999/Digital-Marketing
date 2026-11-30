<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancePackagePrice extends Model
{
    protected $table = 'finance_package_prices';

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'setup_fee' => 'decimal:2', 'trial_days' => 'integer', 'effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean'];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
