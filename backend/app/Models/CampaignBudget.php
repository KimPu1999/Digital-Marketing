<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignBudget extends Model
{
    protected $guarded = [];

    protected $casts = ['approved_budget' => 'decimal:2', 'daily_limit' => 'decimal:2', 'actual_spend' => 'decimal:2', 'attributed_value' => 'decimal:2'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
