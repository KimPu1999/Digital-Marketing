<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SocialSyncRun extends Model { protected $guarded = []; protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime']; public function account() { return $this->belongsTo(SocialAccount::class, 'social_account_id'); } }
