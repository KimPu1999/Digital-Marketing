<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDeliverableVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['size' => 'integer'];

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(ProjectDeliverable::class, 'deliverable_id');
    }
}
