<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['requested_date' => 'date', 'estimated_hours' => 'decimal:2'];
    public function client() { return $this->belongsTo(Client::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function task() { return $this->belongsTo(ProjectTask::class, 'task_id'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
}
