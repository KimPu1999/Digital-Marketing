<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailSubscriber extends Model
{
    protected $guarded = [];

    protected $casts = ['consented_at' => 'datetime', 'unsubscribed_at' => 'datetime', 'attributes' => 'array'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
