<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceBillingSetting extends Model
{
    protected $table = 'finance_billing_settings';

    protected $guarded = [];

    protected $casts = ['value' => 'array', 'is_sensitive' => 'boolean'];
}
