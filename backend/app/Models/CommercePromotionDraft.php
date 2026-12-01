<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommercePromotionDraft extends Model { protected $guarded = []; protected $casts = ['rules' => 'array']; public function store() { return $this->belongsTo(CommerceStore::class, 'commerce_store_id'); } }
