<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceCreditNote extends Model
{
    protected $table = 'finance_credit_notes';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'issued_at' => 'date', 'snapshot' => 'array'];
}
