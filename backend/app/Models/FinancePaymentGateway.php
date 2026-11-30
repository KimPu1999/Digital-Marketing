<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancePaymentGateway extends Model
{
    protected $table = 'finance_payment_gateways';

    protected $guarded = [];

    protected $casts = ['credentials' => 'encrypted:array', 'supported_currencies' => 'array', 'capabilities' => 'array', 'is_enabled' => 'boolean', 'verified_at' => 'datetime'];
}
