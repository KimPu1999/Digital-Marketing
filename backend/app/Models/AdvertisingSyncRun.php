<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdvertisingSyncRun extends Model { protected $guarded = []; protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime']; public function account() { return $this->belongsTo(AdvertisingAccount::class, 'advertising_account_id'); } }
