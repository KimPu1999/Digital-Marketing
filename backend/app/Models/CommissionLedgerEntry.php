<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionLedgerEntry extends Model
{
    protected $guarded = [];
    protected $casts = ['eligible_amount' => 'decimal:2', 'commission_amount' => 'decimal:2', 'rate' => 'decimal:4', 'available_at' => 'datetime', 'evidence' => 'array'];
}
