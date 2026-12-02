<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainVerificationChallenge extends Model
{
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'verified_at' => 'datetime'];
    public function domain(): BelongsTo { return $this->belongsTo(TenantDomain::class, 'tenant_domain_id'); }
}
