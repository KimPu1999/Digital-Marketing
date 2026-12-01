<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantBranding extends Model
{
    protected $table = 'tenant_branding';
    protected $guarded = [];
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
