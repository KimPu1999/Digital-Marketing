<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['website_project_id', 'title', 'slug', 'description', 'template', 'page_type', 'status', 'approval_status', 'visibility', 'access_policy', 'show_in_navigation', 'is_homepage', 'seo_settings', 'builder_schema_version', 'featured_image_id', 'author_id', 'created_by', 'updated_by', 'published_revision_id', 'published_at', 'scheduled_at'];

    protected function casts(): array
    {
        return ['show_in_navigation' => 'boolean', 'is_homepage' => 'boolean', 'seo_settings' => 'array', 'published_at' => 'datetime', 'scheduled_at' => 'datetime'];
    }

    public function sections() { return $this->hasMany(PageSection::class)->orderBy('sort_order'); }
    public function revisions() { return $this->hasMany(PageRevision::class)->latest('revision_number'); }
    public function publishedRevision() { return $this->belongsTo(PageRevision::class, 'published_revision_id'); }
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
}
