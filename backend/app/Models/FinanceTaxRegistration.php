<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceTaxRegistration extends Model
{
    protected $table = 'finance_tax_registrations';
    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];

    public function jurisdiction(): BelongsTo { return $this->belongsTo(FinanceTaxJurisdiction::class, 'jurisdiction_id'); }
    public function transactions(): HasMany { return $this->hasMany(FinanceTaxTransaction::class, 'registration_id'); }
}
