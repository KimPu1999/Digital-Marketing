<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommerceSyncRun extends Model { protected $guarded = []; protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime']; public function store() { return $this->belongsTo(CommerceStore::class, 'commerce_store_id'); } }
