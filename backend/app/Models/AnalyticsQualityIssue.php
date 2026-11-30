<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsQualityIssue extends Model
{
    protected $table = 'analytics_quality_issues';

    protected $guarded = [];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'detected_at' => 'datetime', 'resolved_at' => 'datetime'];
}
