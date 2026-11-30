<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderContract;
use RuntimeException;

final class AiProviderFactory
{
    public function make(?string $driver = null): AiProviderContract
    {
        $driver ??= (string) config('ai.driver', 'openai');
        if ($driver === 'fake') {
            return new FakeAiProvider;
        }
        if ($driver !== 'openai') {
            throw new RuntimeException('Unsupported AI provider driver.');
        }

        $envName = (string) config('ai.openai.api_key_env', 'OPENAI_API_KEY');
        $apiKey = (string) env($envName, '');

        return new OpenAiProvider(
            (string) config('ai.openai.base_url'),
            $apiKey,
            (int) config('ai.openai.timeout', 30),
            (int) config('ai.openai.connect_timeout', 10),
            (int) config('ai.openai.stream_timeout', 180),
            (int) config('ai.openai.stream_read_timeout', 60),
        );
    }
}
