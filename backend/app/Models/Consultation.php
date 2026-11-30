<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Consultation extends Model { use \App\Models\Concerns\AppliesCrmOwnerScope; protected $guarded=[]; protected $casts=['starts_at'=>'datetime']; public function lead(){return $this->belongsTo(Lead::class);} public function client(){return $this->belongsTo(Client::class);} }
