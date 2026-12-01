<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdvertisingProviderDefinition extends Model { protected $guarded = []; protected $casts = ['capabilities' => 'array', 'supported_mutations' => 'array']; public function accounts() { return $this->hasMany(AdvertisingAccount::class, 'provider_definition_id'); } }
