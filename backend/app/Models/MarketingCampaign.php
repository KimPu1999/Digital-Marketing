<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketingCampaign extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['objectives' => 'array', 'channels' => 'array', 'target_audience' => 'array', 'expected_results' => 'array', 'kpi_targets' => 'array', 'external_references' => 'array', 'start_date' => 'date', 'end_date' => 'date', 'budget' => 'decimal:2', 'archived_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'campaign_manager_id');
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(CampaignObjective::class, 'campaign_id');
    }

    public function channels(): HasMany
    {
        return $this->hasMany(CampaignChannel::class, 'campaign_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CampaignMember::class, 'campaign_id');
    }

    public function budgetRecord(): HasOne
    {
        return $this->hasOne(CampaignBudget::class, 'campaign_id');
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(CampaignMetric::class, 'campaign_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(CampaignApproval::class, 'campaign_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CampaignActivity::class, 'campaign_id');
    }

    public function experiments(): HasMany
    {
        return $this->hasMany(MarketingExperiment::class, 'campaign_id');
    }
}
