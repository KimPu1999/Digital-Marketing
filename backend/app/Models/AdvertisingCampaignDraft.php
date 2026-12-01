<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdvertisingCampaignDraft extends Model { protected $guarded = []; protected $casts = ['configuration' => 'array', 'approved_at' => 'datetime']; public function campaign() { return $this->belongsTo(MarketingCampaign::class); } public function account() { return $this->belongsTo(AdvertisingAccount::class, 'advertising_account_id'); } }
