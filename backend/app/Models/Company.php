<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\SoftDeletes; use Illuminate\Database\Eloquent\Relations\HasMany;
class Company extends Model { use SoftDeletes, \App\Models\Concerns\AppliesCrmOwnerScope; protected $guarded=[]; public function clients(): HasMany { return $this->hasMany(Client::class); } public function contacts(): HasMany { return $this->hasMany(Contact::class); } public function deals(): HasMany { return $this->hasMany(Deal::class); } }
