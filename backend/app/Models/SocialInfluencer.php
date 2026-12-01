<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SocialInfluencer extends Model { protected $guarded = []; protected $casts = ['platform_profiles' => 'array']; }
