<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'slug', 'description', 'template', 'status', 'visibility', 'show_in_navigation', 'featured_image_id', 'author_id', 'created_by', 'updated_by', 'published_revision_id', 'published_at', 'scheduled_at'];

    protected function casts(): array
    {
        return ['show_in_navigation' => 'boolean', 'published_at' => 'datetime', 'scheduled_at' => 'datetime'];
    }

    public function sections() { return $this->hasMany(PageSection::class)->orderBy('sort_order'); }
    public function revisions() { return $this->hasMany(PageRevision::class)->latest('revision_number'); }
    public function publishedRevision() { return $this->belongsTo(PageRevision::class, 'published_revision_id'); }
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
}
