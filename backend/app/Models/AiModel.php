<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    protected $table = 'ai_models';

    protected $fillable = ['provider_id', 'identifier', 'display_name', 'capabilities', 'max_input_tokens', 'max_output_tokens', 'pricing', 'default_use_case', 'is_active'];

    protected $casts = ['capabilities' => 'array', 'pricing' => 'array', 'is_active' => 'boolean'];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }
}
