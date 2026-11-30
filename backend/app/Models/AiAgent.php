<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgent extends Model
{
    protected $fillable = ['created_by', 'name', 'slug', 'instructions', 'allowed_tools', 'settings', 'is_active'];

    protected $casts = ['allowed_tools' => 'array', 'settings' => 'array', 'is_active' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AiAgentRun::class);
    }
}
