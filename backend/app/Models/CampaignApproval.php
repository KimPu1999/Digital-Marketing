<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignApproval extends Model
{
    protected $guarded = [];

    protected $casts = ['requested_at' => 'datetime', 'decided_at' => 'datetime'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
