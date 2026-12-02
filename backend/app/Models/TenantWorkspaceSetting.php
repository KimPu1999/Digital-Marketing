<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantWorkspaceSetting extends Model
{
    protected $guarded = [];
    protected $casts = ['enabled' => 'boolean', 'changed_at' => 'datetime'];
}
