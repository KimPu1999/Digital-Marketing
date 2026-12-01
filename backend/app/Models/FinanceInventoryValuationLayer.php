<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceInventoryValuationLayer extends Model
{
    protected $table = 'finance_inventory_valuation_layers';
    protected $guarded = [];
    protected $casts = ['quantity_received' => 'decimal:8', 'quantity_remaining' => 'decimal:8', 'unit_cost' => 'decimal:8', 'received_at' => 'date'];

    public function item(): BelongsTo { return $this->belongsTo(FinanceInventoryItem::class, 'item_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(FinanceInventoryWarehouse::class, 'warehouse_id'); }
    public function movement(): BelongsTo { return $this->belongsTo(FinanceInventoryMovement::class, 'movement_id'); }
}
