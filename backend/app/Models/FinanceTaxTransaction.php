<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceTaxTransaction extends Model
{
    protected $table = 'finance_tax_transactions';
    protected $guarded = [];
    protected $casts = ['taxable_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'recoverable_amount' => 'decimal:2', 'nonrecoverable_amount' => 'decimal:2', 'recognized_at' => 'datetime', 'calculation_snapshot' => 'array'];

    public function registration(): BelongsTo { return $this->belongsTo(FinanceTaxRegistration::class, 'registration_id'); }
    public function taxCodeVersion(): BelongsTo { return $this->belongsTo(FinanceTaxCodeVersion::class, 'tax_code_version_id'); }
}
