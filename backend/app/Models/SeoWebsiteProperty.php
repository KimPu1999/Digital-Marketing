<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoWebsiteProperty extends Model { protected $guarded = []; protected $casts = ['supported_languages' => 'array', 'sitemap_urls' => 'array', 'verified_at' => 'datetime']; public function project() { return $this->belongsTo(SeoProject::class, 'seo_project_id'); } public function crawls() { return $this->hasMany(SeoCrawlRun::class); } }
