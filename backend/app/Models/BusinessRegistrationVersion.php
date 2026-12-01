<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessRegistrationVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['snapshot' => 'array'];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(BusinessRegistration::class, 'business_registration_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
