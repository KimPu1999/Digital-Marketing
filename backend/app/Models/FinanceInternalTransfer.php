<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FinanceInternalTransfer extends Model { protected $table = 'finance_internal_transfers'; protected $guarded = []; protected $casts = ['requested_date' => 'date', 'amount' => 'decimal:2', 'fee' => 'decimal:2']; }
