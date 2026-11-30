<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LeadScoreRule extends Model { protected $guarded=[]; protected $casts=['weight'=>'integer','is_enabled'=>'boolean']; }
