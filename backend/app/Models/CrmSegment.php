<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmSegment extends Model { protected $table='crm_segments'; protected $guarded=[]; protected $casts=['conditions'=>'array','is_active'=>'boolean']; }
