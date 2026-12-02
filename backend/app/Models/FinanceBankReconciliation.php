<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FinanceBankReconciliation extends Model { protected $table = 'finance_bank_reconciliations'; protected $guarded = []; protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'statement_closing_balance' => 'decimal:2', 'book_balance' => 'decimal:2', 'unexplained_difference' => 'decimal:2', 'finalized_at' => 'datetime']; }
