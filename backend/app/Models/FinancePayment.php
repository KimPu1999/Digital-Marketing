<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancePayment extends Model
{
    protected $table = 'finance_payments';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'confirmed_at' => 'datetime'];

    public function allocations(): HasMany
    {
        return $this->hasMany(FinancePaymentAllocation::class, 'payment_id');
    }
}
