<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\AppliesCrmOwnerScope;

class Lead extends Model
{
    use SoftDeletes, AppliesCrmOwnerScope;
    protected $fillable = ['full_name', 'email', 'phone', 'company_name', 'subject', 'message', 'source', 'status', 'metadata', 'assigned_to', 'follow_up_at', 'privacy_consented_at', 'source_ip_hash', 'dedupe_key', 'is_spam', 'archived_at', 'last_contacted_at', 'lead_source_id', 'lead_score', 'qualification_status', 'priority', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'landing_page', 'referral_url', 'converted_at'];
    protected $casts = ['metadata' => 'array', 'follow_up_at' => 'datetime', 'privacy_consented_at' => 'datetime', 'archived_at' => 'datetime', 'last_contacted_at' => 'datetime', 'converted_at' => 'datetime', 'is_spam' => 'boolean'];
    public function notes(): HasMany { return $this->hasMany(LeadNote::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function quoteRequests(): HasMany { return $this->hasMany(QuoteRequest::class); }
}
