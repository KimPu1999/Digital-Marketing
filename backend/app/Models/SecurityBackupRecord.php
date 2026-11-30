<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityBackupRecord extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'verified_at' => 'datetime'];
}
