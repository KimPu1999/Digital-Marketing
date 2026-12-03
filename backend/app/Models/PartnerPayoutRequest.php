<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerPayoutRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['requested_amount' => 'decimal:2', 'approved_amount' => 'decimal:2', 'requested_at' => 'datetime', 'approved_at' => 'datetime', 'paid_at' => 'datetime'];
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function payoutAccount(): BelongsTo { return $this->belongsTo(PartnerPayoutAccount::class, 'payout_account_id'); }
}
