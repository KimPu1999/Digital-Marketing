<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdvertisingBudgetReservation extends Model { protected $guarded = []; protected $casts = ['amount' => 'decimal:2']; public function account() { return $this->belongsTo(AdvertisingAccount::class, 'advertising_account_id'); } public function campaign() { return $this->belongsTo(MarketingCampaign::class); } }
