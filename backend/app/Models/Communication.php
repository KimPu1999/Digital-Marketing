<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Communication extends Model { use \App\Models\Concerns\AppliesCrmOwnerScope; protected $guarded=[]; protected $casts=['communicated_at'=>'datetime']; public function communicable(){return $this->morphTo();} }
