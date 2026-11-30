<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends Model
{
    protected $fillable = ['slug', 'name', 'driver', 'base_url', 'credential_env', 'capabilities', 'settings', 'is_enabled', 'last_verified_at', 'last_error'];

    protected $casts = ['capabilities' => 'array', 'settings' => 'array', 'is_enabled' => 'boolean', 'last_verified_at' => 'datetime'];

    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class, 'provider_id');
    }
}
