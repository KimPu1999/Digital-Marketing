<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInventoryWarehouse extends Model
{
    protected $table = 'finance_inventory_warehouses';
    protected $guarded = [];

    public function movements(): HasMany { return $this->hasMany(FinanceInventoryMovement::class, 'warehouse_id'); }
}
