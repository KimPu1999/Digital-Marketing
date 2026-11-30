<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\SoftDeletes; use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Contact extends Model { use SoftDeletes; protected $guarded=[]; protected $casts=['is_primary'=>'boolean','is_decision_maker'=>'boolean']; public function company(): BelongsTo { return $this->belongsTo(Company::class); } public function client(): BelongsTo { return $this->belongsTo(Client::class); } }
