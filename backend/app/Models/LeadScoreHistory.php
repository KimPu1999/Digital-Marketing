<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LeadScoreHistory extends Model { protected $guarded=[]; protected $casts=['score'=>'integer','breakdown'=>'array']; }
