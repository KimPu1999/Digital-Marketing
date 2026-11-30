<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeoKeyword extends Model
{
    protected $guarded = [];

    protected $casts = ['search_volume' => 'decimal:2', 'difficulty' => 'decimal:2', 'estimated_cpc' => 'decimal:2', 'tracking_enabled' => 'boolean'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SeoProject::class, 'seo_project_id');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(SeoRanking::class, 'seo_keyword_id');
    }
}
