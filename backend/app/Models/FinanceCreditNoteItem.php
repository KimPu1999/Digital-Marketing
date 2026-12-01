<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceCreditNoteItem extends Model
{
    protected $table = 'finance_credit_note_items';
    protected $guarded = [];
    protected $casts = ['quantity' => 'decimal:4', 'unit_price' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2'];

    public function creditNote(): BelongsTo { return $this->belongsTo(FinanceCreditNote::class, 'credit_note_id'); }
    public function invoiceItem(): BelongsTo { return $this->belongsTo(FinanceInvoiceItem::class, 'invoice_item_id'); }
}
