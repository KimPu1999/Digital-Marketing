<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmSetting extends Model { protected $table='crm_settings'; protected $guarded=[]; protected $casts=['value'=>'array']; }
