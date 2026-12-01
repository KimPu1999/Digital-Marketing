<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class WebsiteProject extends Model { use SoftDeletes; protected $guarded = []; protected $casts = ['theme_tokens' => 'array', 'domains' => 'array']; public function client() { return $this->belongsTo(Client::class); } public function pages() { return $this->hasMany(Page::class, 'website_project_id'); } public function forms() { return $this->hasMany(WebsiteForm::class); } public function experiments() { return $this->hasMany(WebsiteExperiment::class); } }
