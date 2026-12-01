<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceBankAccount extends Model
{
    use SoftDeletes;

    protected $table = 'finance_bank_accounts';
    protected $guarded = [];
    protected $hidden = ['account_number_encrypted'];
    protected $casts = ['is_restricted' => 'boolean', 'opening_balance' => 'decimal:2', 'opening_balance_date' => 'date', 'last_statement_date' => 'date'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
