<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingExperiment extends Model
{
    protected $guarded = [];

    protected $casts = ['variants' => 'array', 'start_date' => 'date', 'end_date' => 'date'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
