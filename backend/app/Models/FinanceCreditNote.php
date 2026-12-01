<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceCreditNote extends Model
{
    protected $table = 'finance_credit_notes';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'issued_at' => 'date', 'snapshot' => 'array'];

    public function invoice(): BelongsTo { return $this->belongsTo(FinanceInvoice::class, 'invoice_id'); }
    public function items(): HasMany { return $this->hasMany(FinanceCreditNoteItem::class, 'credit_note_id'); }
}
