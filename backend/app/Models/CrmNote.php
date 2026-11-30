<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmNote extends Model { use \App\Models\Concerns\AppliesCrmOwnerScope; protected $table='crm_notes'; protected $guarded=[]; protected $casts=['is_pinned'=>'boolean']; public function notable(){return $this->morphTo();} }
