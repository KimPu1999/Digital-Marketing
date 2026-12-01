<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerEvent extends Model { protected $guarded = []; protected $casts = ['properties' => 'array', 'occurred_at' => 'datetime', 'processed_at' => 'datetime']; }
