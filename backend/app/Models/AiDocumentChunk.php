<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDocumentChunk extends Model
{
    protected $fillable = ['ai_document_id', 'chunk_index', 'content', 'embedding', 'embedding_model', 'metadata'];

    protected $casts = ['metadata' => 'array'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(AiDocument::class, 'ai_document_id');
    }
}
