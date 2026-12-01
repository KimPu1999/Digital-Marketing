<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceTaxCodeVersion extends Model
{
    protected $table = 'finance_tax_code_versions';
    protected $guarded = [];
    protected $casts = ['rate' => 'decimal:8', 'fixed_amount' => 'decimal:8', 'bracket_structure' => 'array', 'effective_from' => 'date', 'effective_to' => 'date', 'is_inclusive' => 'boolean', 'approved_at' => 'datetime', 'activated_at' => 'datetime'];

    public function taxCode(): BelongsTo { return $this->belongsTo(FinanceTaxCode::class, 'tax_code_id'); }
    public function transactions(): HasMany { return $this->hasMany(FinanceTaxTransaction::class, 'tax_code_version_id'); }
}
