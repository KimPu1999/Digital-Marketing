<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommerceProviderDefinition extends Model { protected $guarded = []; protected $casts = ['capabilities' => 'array', 'required_permissions' => 'array']; public function stores() { return $this->hasMany(CommerceStore::class); } }
