<?php

namespace App\Services\Ai;

use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\AiUsageRecord;
use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class AiGenerationService
{
    public function __construct(private readonly AiProviderFactory $factory, private readonly AiBudgetService $budget) {}

    /** @param array<int, array{role: string, content: string}> $messages */
    public function generate(User $user, string $feature, array $messages, ?int $clientId = null, ?int $conversationId = null, array $options = []): AiGeneration
    {
        $this->guardInput($messages);
        $providerRecord = $this->providerRecord();
        $providerName = $providerRecord?->slug ?? (string) config('ai.default_provider', 'openai');
        $modelRecord = $this->modelRecord($providerRecord, $options['model'] ?? null);
        $model = $modelRecord?->identifier ?? (string) config('ai.openai.model', '');
        if ($model === '') {
            throw new RuntimeException('No AI model is configured. Set OPENAI_MODEL or create an active AI model record.');
        }

        $estimatedCost = $this->estimateCost($modelRecord, $messages, (int) ($options['max_output_tokens'] ?? config('ai.limits.max_output_tokens')));
        $this->budget->assertWithinBudget($user, $clientId, $estimatedCost);
        $started = microtime(true);
        $generation = AiGeneration::create([
            'user_id' => $user->id,
            'client_id' => $clientId,
            'ai_conversation_id' => $conversationId,
            'feature' => $feature,
            'provider' => $providerName,
            'model' => $model,
            'request_id' => (string) Str::uuid(),
            'idempotency_key' => $options['idempotency_key'] ?? (string) Str::uuid(),
            'status' => 'processing',
            'prompt_hash' => hash('sha256', json_encode($messages, JSON_THROW_ON_ERROR)),
            'input_excerpt' => config('ai.privacy.store_full_prompts') ? json_encode($messages, JSON_THROW_ON_ERROR) : Str::limit((string) collect($messages)->pluck('content')->implode(' '), 1000),
            'estimated_cost' => $estimatedCost,
            'currency' => 'USD',
            'metadata' => ['live_provider_verified' => false],
        ]);

        try {
            $result = $this->factory->make($providerRecord?->driver)->generate($model, $messages, $options);
            $duration = (int) round((microtime(true) - $started) * 1000);
            $generation->update([
                'request_id' => $result->requestId ?: $generation->request_id,
                'model' => $result->model ?: $model,
                'status' => 'completed',
                'output' => $result->text,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'duration_ms' => $duration,
                'metadata' => $result->metadata + ['live_provider_verified' => $result->metadata['provider'] ?? null ? true : false],
            ]);
            $this->recordUsage($generation, $result->inputTokens, $result->outputTokens, $duration, 'completed');
        } catch (Throwable $exception) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($exception), 'error_message' => Str::limit($exception->getMessage(), 1000), 'duration_ms' => (int) round((microtime(true) - $started) * 1000)]);
            $this->recordUsage($generation, null, null, $generation->duration_ms, 'failed');
            throw $exception;
        }

        return $generation->fresh();
    }

    /** @param array<int, array{role: string, content: string}> $messages */
    public function stream(User $user, string $feature, array $messages, ?int $clientId = null, ?int $conversationId = null, array $options = []): iterable
    {
        $this->guardInput($messages);
        $providerRecord = $this->providerRecord();
        $providerName = $providerRecord?->slug ?? (string) config('ai.default_provider', 'openai');
        $modelRecord = $this->modelRecord($providerRecord, $options['model'] ?? null);
        $model = $modelRecord?->identifier ?? (string) config('ai.openai.model', '');
        if ($model === '') {
            throw new RuntimeException('No AI model is configured. Set OPENAI_MODEL or create an active AI model record.');
        }
        $estimatedCost = $this->estimateCost($modelRecord, $messages, (int) ($options['max_output_tokens'] ?? config('ai.limits.max_output_tokens')));
        $this->budget->assertWithinBudget($user, $clientId, $estimatedCost);
        $started = microtime(true);
        $generation = AiGeneration::create([
            'user_id' => $user->id,
            'client_id' => $clientId,
            'ai_conversation_id' => $conversationId,
            'feature' => $feature,
            'provider' => $providerName,
            'model' => $model,
            'request_id' => (string) Str::uuid(),
            'idempotency_key' => $options['idempotency_key'] ?? (string) Str::uuid(),
            'status' => 'processing',
            'prompt_hash' => hash('sha256', json_encode($messages, JSON_THROW_ON_ERROR)),
            'input_excerpt' => config('ai.privacy.store_full_prompts') ? json_encode($messages, JSON_THROW_ON_ERROR) : Str::limit((string) collect($messages)->pluck('content')->implode(' '), 1000),
            'estimated_cost' => $estimatedCost,
            'currency' => 'USD',
            'metadata' => ['live_provider_verified' => false],
        ]);
        $text = '';
        $completed = false;
        try {
            foreach ($this->factory->make($providerRecord?->driver)->stream($model, $messages, $options) as $event) {
                if (($event['type'] ?? null) === 'error') {
                    throw new RuntimeException((string) ($event['error'] ?? 'AI streaming failed.'));
                }
                if (($event['type'] ?? null) === 'delta') {
                    $delta = (string) ($event['delta'] ?? '');
                    $text .= $delta;
                    yield ['type' => 'delta', 'delta' => $delta];
                }
                if (($event['type'] ?? null) === 'completed' && isset($event['result'])) {
                    if ($completed) {
                        continue;
                    }
                    $completed = true;
                    $result = $event['result'];
                    $duration = (int) round((microtime(true) - $started) * 1000);
                    $generation->update(['request_id' => $result->requestId ?: $generation->request_id, 'model' => $result->model ?: $model, 'status' => 'completed', 'output' => $result->text ?: $text, 'input_tokens' => $result->inputTokens, 'output_tokens' => $result->outputTokens, 'duration_ms' => $duration, 'metadata' => $result->metadata + ['live_provider_verified' => $result->metadata['provider'] ?? null ? true : false]]);
                    $this->recordUsage($generation, $result->inputTokens, $result->outputTokens, $duration, 'completed');
                    yield ['type' => 'completed', 'generation' => $generation->fresh()];
                }
            }
            if (! $completed) {
                throw new RuntimeException('The AI provider stream disconnected before completion.');
            }
        } catch (Throwable $exception) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($exception), 'error_message' => Str::limit($exception->getMessage(), 1000), 'duration_ms' => (int) round((microtime(true) - $started) * 1000)]);
            $this->recordUsage($generation, null, null, $generation->duration_ms, 'failed');
            throw $exception;
        }
    }

    public function providerRecord(): ?AiProvider
    {
        return AiProvider::query()->where('slug', config('ai.default_provider', 'openai'))->first();
    }

    public function modelRecord(?AiProvider $provider, ?string $requested = null): ?AiModel
    {
        if (! $provider) {
            return null;
        }

        return $provider->models()->where('is_active', true)->when($requested, fn ($query) => $query->where('identifier', $requested))->orderByDesc('default_use_case')->first();
    }

    private function guardInput(array $messages): void
    {
        $text = collect($messages)->pluck('content')->implode(' ');
        if (trim($text) === '' || mb_strlen($text) > (int) config('ai.limits.max_input_chars')) {
            throw new RuntimeException('The AI request is empty or exceeds the configured input limit.');
        }
    }

    private function estimateCost(?AiModel $model, array $messages, int $outputTokens): float
    {
        if (! $model?->pricing) {
            return 0.0;
        }
        $inputTokens = max(1, str_word_count(collect($messages)->pluck('content')->implode(' ')));
        $input = (float) ($model->pricing['input_per_1k'] ?? 0);
        $output = (float) ($model->pricing['output_per_1k'] ?? 0);

        return (($inputTokens / 1000) * $input) + (($outputTokens / 1000) * $output);
    }

    private function recordUsage(AiGeneration $generation, ?int $inputTokens, ?int $outputTokens, ?int $duration, string $status): void
    {
        AiUsageRecord::create([
            'ai_generation_id' => $generation->id,
            'user_id' => $generation->user_id,
            'client_id' => $generation->client_id,
            'provider' => $generation->provider,
            'model' => $generation->model,
            'feature' => $generation->feature,
            'request_id' => $generation->request_id,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'estimated_cost' => $generation->estimated_cost,
            'currency' => $generation->currency,
            'status' => $status,
            'duration_ms' => $duration,
        ]);
    }
}
