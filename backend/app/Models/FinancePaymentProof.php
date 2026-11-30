<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancePaymentProof extends Model
{
    protected $table = 'finance_payment_proofs';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'transfer_date' => 'date', 'submitted_at' => 'datetime'];
}
