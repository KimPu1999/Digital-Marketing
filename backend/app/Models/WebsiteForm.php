<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WebsiteForm extends Model { protected $guarded = []; protected $casts = ['schema' => 'array']; public function website() { return $this->belongsTo(WebsiteProject::class, 'website_project_id'); } }
