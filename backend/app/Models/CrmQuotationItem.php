<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmQuotationItem extends Model
{
    protected $table = 'crm_quotation_items';
    protected $guarded = [];
    protected $casts = ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2'];

    public function quotation(): BelongsTo { return $this->belongsTo(CrmQuotation::class, 'quotation_id'); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
}
