<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SocialProviderDefinition extends Model { protected $guarded = []; protected $casts = ['capabilities' => 'array', 'required_permissions' => 'array']; }
