<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdvertisingAccount extends Model { protected $guarded = []; protected $casts = ['permissions' => 'array', 'last_synced_at' => 'datetime']; public function provider() { return $this->belongsTo(AdvertisingProviderDefinition::class, 'provider_definition_id'); } public function campaigns() { return $this->hasMany(AdvertisingCampaignDraft::class); } }
