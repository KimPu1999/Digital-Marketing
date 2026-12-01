<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceTaxCode extends Model
{
    protected $table = 'finance_tax_codes';
    protected $guarded = [];

    public function jurisdiction(): BelongsTo { return $this->belongsTo(FinanceTaxJurisdiction::class, 'jurisdiction_id'); }
    public function versions(): HasMany { return $this->hasMany(FinanceTaxCodeVersion::class, 'tax_code_id'); }
}
