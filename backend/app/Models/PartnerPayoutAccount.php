<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerPayoutAccount extends Model
{
    protected $guarded = [];
    protected $hidden = ['destination_hash'];
    protected $casts = ['verified_at' => 'datetime'];
}
