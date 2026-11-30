<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmActivity extends Model { use \App\Models\Concerns\AppliesCrmOwnerScope; protected $table='crm_activities'; protected $guarded=[]; protected $casts=['scheduled_at'=>'datetime','completed_at'=>'datetime']; public function related(){return $this->morphTo();} }
