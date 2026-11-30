<?php

namespace App\Services\Ai;

final readonly class AiProviderResult
{
    /** @param array<string, mixed> $metadata */
    public function __construct(
        public string $text,
        public ?string $requestId = null,
        public ?string $model = null,
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
        public array $metadata = [],
    ) {}
}
