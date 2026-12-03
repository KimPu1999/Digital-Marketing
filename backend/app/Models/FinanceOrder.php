<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FinanceOrder extends Model
{
    protected $table = 'finance_orders';

    protected $guarded = [];

    protected $casts = ['subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2', 'ordered_at' => 'date'];

    public function items(): HasMany
    {
        return $this->hasMany(FinanceOrderItem::class, 'order_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(FinanceInvoice::class, 'order_id');
    }
}
