<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignObjective extends Model
{
    protected $guarded = [];

    protected $casts = ['target_value' => 'decimal:4', 'actual_value' => 'decimal:4', 'last_updated_at' => 'datetime'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
