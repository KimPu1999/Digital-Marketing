<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInventoryItem extends Model
{
    protected $table = 'finance_inventory_items';
    protected $guarded = [];
    protected $casts = ['reorder_level' => 'decimal:8', 'safety_stock' => 'decimal:8'];

    public function movements(): HasMany { return $this->hasMany(FinanceInventoryMovement::class, 'item_id'); }
    public function valuationLayers(): HasMany { return $this->hasMany(FinanceInventoryValuationLayer::class, 'item_id'); }
}
