<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\Relations\HasMany;
class Pipeline extends Model { protected $guarded=[]; protected $casts=['is_active'=>'boolean']; public function stages(): HasMany { return $this->hasMany(PipelineStage::class)->orderBy('sort_order'); } public function deals(): HasMany { return $this->hasMany(Deal::class); } }
