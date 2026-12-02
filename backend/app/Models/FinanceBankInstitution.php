<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FinanceBankInstitution extends Model { protected $table = 'finance_bank_institutions'; protected $guarded = []; protected $casts = ['supported_account_types' => 'array']; }
