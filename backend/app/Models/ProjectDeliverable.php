<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectDeliverable extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'required' => 'boolean', 'customer_visible' => 'boolean'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProjectDeliverableVersion::class, 'deliverable_id');
    }
}
