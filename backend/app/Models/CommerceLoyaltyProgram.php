<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CommerceLoyaltyProgram extends Model { protected $guarded = []; protected $casts = ['redemption_value' => 'decimal:4']; public function ledger() { return $this->hasMany(CommercePointsLedger::class, 'loyalty_program_id'); } }
