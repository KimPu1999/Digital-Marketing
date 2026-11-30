<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmQuotation extends Model
{
    use SoftDeletes, \App\Models\Concerns\AppliesCrmOwnerScope;

    protected $table = 'crm_quotations';
    protected $guarded = [];
    protected $casts = ['subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2', 'valid_until' => 'date', 'issue_date' => 'date', 'expiry_date' => 'date', 'approved_at' => 'datetime', 'sent_at' => 'datetime', 'accepted_at' => 'datetime', 'rejected_at' => 'datetime'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function deal(): BelongsTo { return $this->belongsTo(Deal::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany { return $this->hasMany(CrmQuotationItem::class, 'quotation_id'); }
}
