<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommerceProductObservation extends Model { protected $guarded = []; protected $casts = ['price' => 'decimal:2', 'payload_metadata' => 'array', 'observed_at' => 'datetime']; public function store() { return $this->belongsTo(CommerceStore::class, 'commerce_store_id'); } }
