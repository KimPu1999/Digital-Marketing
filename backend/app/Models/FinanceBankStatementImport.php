<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FinanceBankStatementImport extends Model { protected $table = 'finance_bank_statement_imports'; protected $guarded = []; protected $casts = ['period_start' => 'date', 'period_end' => 'date']; }
