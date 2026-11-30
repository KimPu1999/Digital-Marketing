<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceWebhookEvent extends Model
{
    protected $table = 'finance_webhook_events';

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'processed_at' => 'datetime'];
}
