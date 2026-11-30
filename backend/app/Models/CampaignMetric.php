<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignMetric extends Model
{
    protected $guarded = [];

    protected $casts = ['metric_date' => 'date', 'value' => 'decimal:6', 'synchronized_at' => 'datetime', 'dimensions' => 'array'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
