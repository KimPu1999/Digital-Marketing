<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WebsiteExperiment extends Model { protected $guarded = []; protected $casts = ['variants' => 'array', 'started_at' => 'datetime', 'ended_at' => 'datetime']; public function website() { return $this->belongsTo(WebsiteProject::class, 'website_project_id'); } public function page() { return $this->belongsTo(Page::class); } }
