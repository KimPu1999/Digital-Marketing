<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceAccountingSourceEvent extends Model
{
    protected $table = 'finance_accounting_source_events';
    protected $guarded = [];
    protected $casts = ['evidence' => 'array'];
}
