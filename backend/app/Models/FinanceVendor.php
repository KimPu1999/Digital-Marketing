<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceVendor extends Model
{
    use SoftDeletes;

    protected $table = 'finance_vendors';

    protected $guarded = [];

    protected $casts = ['capabilities' => 'array', 'verified_at' => 'datetime', 'suspended_at' => 'datetime', 'archived_at' => 'datetime'];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
