<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommerceStore extends Model { protected $guarded = []; protected $casts = ['permissions' => 'array', 'last_synced_at' => 'datetime']; public function provider() { return $this->belongsTo(CommerceProviderDefinition::class, 'provider_definition_id'); } public function products() { return $this->hasMany(CommerceProductObservation::class); } }
