<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timesheet extends Model
{
    protected $table = 'project_timesheets';

    protected $guarded = [];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
