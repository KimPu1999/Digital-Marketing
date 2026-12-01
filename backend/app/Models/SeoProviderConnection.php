<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoProviderConnection extends Model { protected $guarded = []; protected $casts = ['granted_scopes' => 'array', 'last_synced_at' => 'datetime']; public function project() { return $this->belongsTo(SeoProject::class, 'seo_project_id'); } }
