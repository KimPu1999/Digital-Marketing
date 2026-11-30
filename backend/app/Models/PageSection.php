<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PageSection extends Model
{
    use SoftDeletes;

    protected $fillable = ['page_id', 'type', 'configuration', 'sort_order', 'enabled', 'schema_version'];
    protected function casts(): array { return ['configuration' => 'array', 'enabled' => 'boolean']; }
    public function page() { return $this->belongsTo(Page::class); }
}
