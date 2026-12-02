<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FinanceBankTransaction extends Model { protected $table = 'finance_bank_transactions'; protected $guarded = []; protected $casts = ['transaction_date' => 'date', 'value_date' => 'date', 'amount' => 'decimal:2']; public function account(): BelongsTo { return $this->belongsTo(FinanceBankAccount::class, 'bank_account_id'); } }
