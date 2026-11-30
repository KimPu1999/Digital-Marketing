<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectTemplate extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['objectives' => 'array', 'deliverables' => 'array'];

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTemplateTask::class);
    }
}
