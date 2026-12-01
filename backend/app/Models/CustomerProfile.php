<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerProfile extends Model
{
    protected $guarded = [];
    protected $casts = ['attributes' => 'array', 'provenance' => 'array', 'first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
    public function identifiers(): HasMany { return $this->hasMany(CustomerIdentifier::class); }
    public function events(): HasMany { return $this->hasMany(CustomerEvent::class); }
    public function consents(): HasMany { return $this->hasMany(CustomerConsent::class); }
    public function messages(): HasMany { return $this->hasMany(OmnichannelMessage::class); }
}
