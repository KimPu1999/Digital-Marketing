<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SocialMention extends Model { protected $guarded = []; protected $casts = ['metadata' => 'array', 'occurred_at' => 'datetime', 'classified_at' => 'datetime']; }
