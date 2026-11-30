<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskChecklistItem extends Model
{
    protected $guarded = [];

    protected $casts = ['is_completed' => 'boolean', 'completed_at' => 'datetime'];
}
