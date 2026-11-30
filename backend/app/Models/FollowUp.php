<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FollowUp extends Model { use \App\Models\Concerns\AppliesCrmOwnerScope; protected $guarded=[]; protected $casts=['due_at'=>'datetime','reminder_at'=>'datetime','reminder_notified_at'=>'datetime','completed_at'=>'datetime']; public function lead(): BelongsTo { return $this->belongsTo(Lead::class); } public function client(): BelongsTo { return $this->belongsTo(Client::class); } public function deal(): BelongsTo { return $this->belongsTo(Deal::class); } public function assignedTo(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); } }
