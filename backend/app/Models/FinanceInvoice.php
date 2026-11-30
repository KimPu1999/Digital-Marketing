<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInvoice extends Model
{
    protected $table = 'finance_invoices';

    protected $guarded = [];

    protected $casts = ['issue_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total' => 'decimal:2', 'paid_amount' => 'decimal:2', 'credit_amount' => 'decimal:2', 'billing_snapshot' => 'array', 'issued_at' => 'datetime', 'voided_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(FinanceInvoiceItem::class, 'invoice_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FinancePaymentAllocation::class, 'invoice_id');
    }
}
