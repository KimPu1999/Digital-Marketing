<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OmnichannelMessage extends Model { protected $guarded = []; protected $casts = ['metadata' => 'array', 'consent_checked_at' => 'datetime', 'sent_at' => 'datetime']; }
