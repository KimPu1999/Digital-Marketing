<?php

namespace App\Contracts;

use App\Services\Ai\AiProviderResult;

interface AiProviderContract
{
    /** @return array{configured: bool, verified: bool, capabilities: array<int, string>, error?: string} */
    public function verify(): array;

    /** @param array<int, array{role: string, content: string}> $messages */
    public function generate(string $model, array $messages, array $options = []): AiProviderResult;

    /** @return iterable<array{type: string, delta?: string, result?: AiProviderResult, error?: string}> */
    public function stream(string $model, array $messages, array $options = []): iterable;
}
