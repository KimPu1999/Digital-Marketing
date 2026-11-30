<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiBudgetLimit extends Model
{
    protected $fillable = ['scope_type', 'scope_id', 'period', 'limit_amount', 'currency', 'warning_percent', 'hard_limit', 'is_enabled'];

    protected $casts = ['limit_amount' => 'decimal:8', 'hard_limit' => 'boolean', 'is_enabled' => 'boolean'];
}
