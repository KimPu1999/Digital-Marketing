<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceTaxJurisdiction extends Model
{
    protected $table = 'finance_tax_jurisdictions';
    protected $guarded = [];
    protected $casts = ['metadata' => 'array'];

    public function registrations(): HasMany { return $this->hasMany(FinanceTaxRegistration::class, 'jurisdiction_id'); }
    public function taxCodes(): HasMany { return $this->hasMany(FinanceTaxCode::class, 'jurisdiction_id'); }
}
