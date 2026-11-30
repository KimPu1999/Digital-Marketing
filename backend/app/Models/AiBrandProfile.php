<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiBrandProfile extends Model
{
    protected $fillable = ['client_id', 'created_by', 'name', 'industry', 'language', 'profile', 'prohibited_terms', 'approved_claims', 'is_active'];

    protected $casts = ['profile' => 'array', 'prohibited_terms' => 'array', 'approved_claims' => 'array', 'is_active' => 'boolean'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
