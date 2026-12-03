<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerAgency extends Model
{
    protected $guarded = [];
    protected $casts = ['attributed_at' => 'datetime', 'approved_at' => 'datetime'];
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
