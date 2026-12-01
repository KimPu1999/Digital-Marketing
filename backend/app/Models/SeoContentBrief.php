<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoContentBrief extends Model { protected $guarded = []; protected $casts = ['supporting_keywords' => 'array', 'outline' => 'array']; public function project() { return $this->belongsTo(SeoProject::class, 'seo_project_id'); } }
