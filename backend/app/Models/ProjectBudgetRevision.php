<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectBudgetRevision extends Model
{
    protected $guarded = [];

    protected $casts = ['previous_budget' => 'decimal:2', 'new_budget' => 'decimal:2'];
}
