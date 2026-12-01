<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInventoryMovement extends Model
{
    protected $table = 'finance_inventory_movements';
    protected $guarded = [];
    protected $casts = ['quantity' => 'decimal:8', 'unit_cost' => 'decimal:8', 'total_cost' => 'decimal:2', 'valuation_snapshot' => 'array', 'occurred_at' => 'date'];

    public function item(): BelongsTo { return $this->belongsTo(FinanceInventoryItem::class, 'item_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(FinanceInventoryWarehouse::class, 'warehouse_id'); }
    public function destinationWarehouse(): BelongsTo { return $this->belongsTo(FinanceInventoryWarehouse::class, 'destination_warehouse_id'); }
    public function valuationLayers(): HasMany { return $this->hasMany(FinanceInventoryValuationLayer::class, 'movement_id'); }
}
