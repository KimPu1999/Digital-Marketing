<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiDashboard extends Model
{
    protected $table = 'bi_dashboards';

    protected $guarded = [];

    protected $casts = ['is_default' => 'boolean', 'is_favorite' => 'boolean', 'tags' => 'array', 'archived_at' => 'datetime', 'published_at' => 'datetime'];

    public function widgets(): HasMany
    {
        return $this->hasMany(BiDashboardWidget::class, 'dashboard_id')->orderBy('sort_order');
    }
}
