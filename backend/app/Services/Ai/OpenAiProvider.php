<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderContract;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OpenAiProvider implements AiProviderContract
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int $timeout = 30,
        private readonly int $connectTimeout = 10,
    ) {}

    public function verify(): array
    {
        if ($this->apiKey === '') {
            return ['configured' => false, 'verified' => false, 'capabilities' => [], 'error' => 'OPENAI_API_KEY is not configured.'];
        }

        try {
            $response = $this->client()->get(rtrim($this->baseUrl, '/').'/models');
        } catch (ConnectionException $exception) {
            return ['configured' => true, 'verified' => false, 'capabilities' => [], 'error' => 'Provider connection failed: '.$exception->getMessage()];
        }

        if (! $response->successful()) {
            return ['configured' => true, 'verified' => false, 'capabilities' => [], 'error' => 'Provider rejected verification with HTTP '.$response->status().'.'];
        }

        return ['configured' => true, 'verified' => true, 'capabilities' => ['text', 'structured', 'streaming', 'embeddings'], 'error' => null];
    }

    public function generate(string $model, array $messages, array $options = []): AiProviderResult
    {
        $response = $this->client()->post(rtrim($this->baseUrl, '/').'/responses', array_filter([
            'model' => $model,
            'input' => array_values($messages),
            'max_output_tokens' => $options['max_output_tokens'] ?? config('ai.limits.max_output_tokens'),
            'text' => isset($options['json_schema']) ? [
                'format' => [
                    'type' => 'json_schema',
                    'name' => $options['json_schema_name'] ?? 'structured_result',
                    'schema' => $options['json_schema'],
                    'strict' => true,
                ],
            ] : null,
        ], static fn (mixed $value): bool => $value !== null));

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI request failed with HTTP '.$response->status().'.');
        }

        $payload = $response->json();
        $text = (string) ($payload['output_text'] ?? $this->extractOutputText($payload['output'] ?? []));
        $usage = $payload['usage'] ?? [];

        return new AiProviderResult(
            text: $text,
            requestId: isset($payload['id']) ? (string) $payload['id'] : null,
            model: isset($payload['model']) ? (string) $payload['model'] : $model,
            inputTokens: isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : null,
            outputTokens: isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : null,
            metadata: ['provider' => 'openai', 'response_status' => $response->status()],
        );
    }

    public function stream(string $model, array $messages, array $options = []): iterable
    {
        if ($this->apiKey === '') {
            yield ['type' => 'error', 'error' => 'OPENAI_API_KEY is not configured.'];

            return;
        }

        $response = $this->client()->withOptions(['stream' => true])->post(rtrim($this->baseUrl, '/').'/responses', [
            'model' => $model,
            'input' => array_values($messages),
            'stream' => true,
            'max_output_tokens' => $options['max_output_tokens'] ?? config('ai.limits.max_output_tokens'),
        ]);

        if (! $response->successful()) {
            yield ['type' => 'error', 'error' => 'OpenAI streaming request failed with HTTP '.$response->status().'.'];

            return;
        }

        $body = $response->toPsrResponse()->getBody();
        $text = '';
        $requestId = null;
        $inputTokens = null;
        $outputTokens = null;
        while (! $body->eof()) {
            $line = trim((string) $body->read(8192));
            foreach (preg_split('/\r?\n/', $line) ?: [] as $eventLine) {
                if (! str_starts_with($eventLine, 'data:')) {
                    continue;
                }
                $data = trim(substr($eventLine, 5));
                if ($data === '[DONE]') {
                    continue;
                }
                $event = json_decode($data, true);
                if (! is_array($event)) {
                    continue;
                }
                $type = (string) ($event['type'] ?? '');
                if ($type === 'response.output_text.delta') {
                    $delta = (string) ($event['delta'] ?? '');
                    $text .= $delta;
                    yield ['type' => 'delta', 'delta' => $delta];
                }
                if ($type === 'response.completed') {
                    $payload = $event['response'] ?? [];
                    $requestId = isset($payload['id']) ? (string) $payload['id'] : null;
                    $usage = $payload['usage'] ?? [];
                    $inputTokens = isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : null;
                    $outputTokens = isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : null;
                }
                if ($type === 'error') {
                    yield ['type' => 'error', 'error' => (string) ($event['error']['message'] ?? 'Provider streaming error.')];
                }
            }
        }

        yield ['type' => 'completed', 'result' => new AiProviderResult($text, $requestId, $model, $inputTokens, $outputTokens, ['provider' => 'openai'])];
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout);
    }

    private function extractOutputText(array $output): string
    {
        return collect($output)->flatMap(static fn (mixed $item): array => is_array($item) ? ($item['content'] ?? []) : [])->map(static fn (mixed $content): string => is_array($content) ? (string) ($content['text'] ?? '') : '')->filter()->implode('');
    }
}
