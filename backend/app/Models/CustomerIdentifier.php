<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerIdentifier extends Model { protected $guarded = []; protected $casts = ['is_verified' => 'boolean', 'verified_at' => 'datetime']; }
