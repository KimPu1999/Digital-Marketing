<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'approved_at' => 'datetime', 'suspended_at' => 'datetime', 'terminated_at' => 'datetime', 'agreement_accepted_at' => 'datetime', 'privacy_consented_at' => 'datetime'];
    public function referralLinks(): HasMany { return $this->hasMany(ReferralLink::class); }
    public function agencies(): HasMany { return $this->hasMany(PartnerAgency::class); }
    public function commissionLedger(): HasMany { return $this->hasMany(CommissionLedgerEntry::class); }
    public function payoutAccounts(): HasMany { return $this->hasMany(PartnerPayoutAccount::class); }
    public function payoutRequests(): HasMany { return $this->hasMany(PartnerPayoutRequest::class); }
}
