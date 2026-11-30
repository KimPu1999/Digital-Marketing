<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityRestoreVerification extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array', 'verified_at' => 'datetime'];

    public function backup(): BelongsTo
    {
        return $this->belongsTo(SecurityBackupRecord::class, 'security_backup_record_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
