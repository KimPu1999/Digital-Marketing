<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommercePointsLedger extends Model { protected $table = 'commerce_points_ledger'; protected $guarded = []; protected $casts = ['metadata' => 'array']; public function program() { return $this->belongsTo(CommerceLoyaltyProgram::class, 'loyalty_program_id'); } }
