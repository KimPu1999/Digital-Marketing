<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerConsent extends Model { protected $guarded = []; protected $casts = ['consented_at' => 'datetime', 'withdrawn_at' => 'datetime']; }
