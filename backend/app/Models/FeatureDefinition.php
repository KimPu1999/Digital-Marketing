<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureDefinition extends Model
{
    protected $guarded = [];
    protected $casts = ['supported_operations' => 'array', 'required_permissions' => 'array'];
    public function workspace(): BelongsTo { return $this->belongsTo(WorkspaceDefinition::class, 'workspace_definition_id'); }
}
