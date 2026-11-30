<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderContract;

/** Deterministic adapter for isolated automated tests only. */
final class FakeAiProvider implements AiProviderContract
{
    public function verify(): array
    {
        return ['configured' => true, 'verified' => false, 'capabilities' => ['text', 'structured', 'streaming'], 'error' => 'Test adapter; no live provider connection was attempted.'];
    }

    public function generate(string $model, array $messages, array $options = []): AiProviderResult
    {
        $last = collect($messages)->last(fn (array $message): bool => $message['role'] === 'user');
        $prompt = is_array($last) ? trim((string) ($last['content'] ?? '')) : '';

        return new AiProviderResult(
            text: '[test-adapter] '.$prompt,
            requestId: 'test-'.hash('sha256', $prompt),
            model: $model,
            inputTokens: str_word_count($prompt),
            outputTokens: max(1, str_word_count($prompt)),
            metadata: ['adapter' => 'fake', 'live_provider_verified' => false],
        );
    }

    public function stream(string $model, array $messages, array $options = []): iterable
    {
        $result = $this->generate($model, $messages, $options);
        foreach (str_split($result->text, 24) as $delta) {
            yield ['type' => 'delta', 'delta' => $delta];
        }
        yield ['type' => 'completed', 'result' => $result];
    }
}
