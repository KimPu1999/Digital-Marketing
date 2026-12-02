<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceDefinition extends Model
{
    protected $guarded = [];
    protected $casts = ['required_modules' => 'array', 'required_permissions' => 'array', 'routes' => 'array'];

    public function features(): HasMany { return $this->hasMany(FeatureDefinition::class); }
}
