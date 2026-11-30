<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingReport extends Model
{
    protected $guarded = [];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'data_sources' => 'array', 'snapshot' => 'array', 'published_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
