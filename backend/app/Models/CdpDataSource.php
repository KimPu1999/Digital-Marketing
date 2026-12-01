<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CdpDataSource extends Model { protected $guarded = []; protected $casts = ['allowed_event_types' => 'array', 'mapping' => 'array', 'last_synced_at' => 'datetime']; }
