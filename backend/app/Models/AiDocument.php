<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiDocument extends Model
{
    protected $fillable = ['ai_knowledge_base_id', 'uploaded_by', 'filename', 'mime_type', 'storage_path', 'checksum', 'version', 'status', 'extracted_text', 'metadata', 'processed_at', 'error_message'];

    protected $casts = ['metadata' => 'array', 'processed_at' => 'datetime'];

    public function knowledgeBase(): BelongsTo
    {
        return $this->belongsTo(AiKnowledgeBase::class, 'ai_knowledge_base_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(AiDocumentChunk::class);
    }
}
