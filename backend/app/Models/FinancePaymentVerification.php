<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancePaymentVerification extends Model
{
    protected $table = 'finance_payment_verifications';

    protected $guarded = [];

    protected $casts = ['reviewed_at' => 'datetime'];
}
