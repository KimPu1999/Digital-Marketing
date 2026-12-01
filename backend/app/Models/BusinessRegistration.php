<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessRegistration extends Model
{
    protected $guarded = [];

    protected $casts = [
        'selected_price' => 'decimal:2',
        'selected_setup_fee' => 'decimal:2',
        'selected_trial_days' => 'integer',
        'pricing_snapshot' => 'array',
        'registration_snapshot' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(BusinessRegistrationVersion::class);
    }
}
