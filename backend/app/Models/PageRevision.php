<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageRevision extends Model
{
    protected $fillable = ['page_id', 'revision_number', 'status', 'title', 'description', 'sections', 'change_summary', 'created_by', 'published_at'];
    protected function casts(): array { return ['sections' => 'array', 'published_at' => 'datetime']; }
    public function page() { return $this->belongsTo(Page::class); }
    public function editor() { return $this->belongsTo(User::class, 'created_by'); }
}
