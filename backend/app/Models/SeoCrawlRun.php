<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoCrawlRun extends Model { protected $guarded = []; protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime']; public function property() { return $this->belongsTo(SeoWebsiteProperty::class, 'seo_website_property_id'); } }
