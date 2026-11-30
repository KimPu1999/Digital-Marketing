<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiDashboardWidget extends Model
{
    protected $table = 'bi_dashboard_widgets';

    protected $guarded = [];

    protected $casts = ['filters' => 'array', 'layout' => 'array'];

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(BiDashboard::class, 'dashboard_id');
    }
}
