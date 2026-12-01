<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiDashboardVersion extends Model
{
    protected $table = 'bi_dashboard_versions';
    protected $guarded = [];
    protected $casts = ['configuration' => 'array', 'published_at' => 'datetime'];
}
