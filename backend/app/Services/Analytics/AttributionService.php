<?php

namespace App\Services\Analytics;

use App\Models\AttributionModel;
use App\Models\AttributionResult;
use App\Models\ConversionEvent;
use Illuminate\Support\Facades\DB;

class AttributionService
{
    public const MODELS = ['first_touch', 'last_touch', 'last_non_direct', 'linear', 'position_based', 'time_decay'];

    public function calculate(ConversionEvent $conversion, AttributionModel $model): array
    {
        $touchpoints = collect($conversion->attribution['touchpoints'] ?? [])->values();
        abort_if($touchpoints->isEmpty(), 422, 'No authorized touchpoints are attached to this conversion.');
        $weights = match ($model->model_type) {
            'first_touch' => $this->single($touchpoints, 0), 'last_touch' => $this->single($touchpoints, $touchpoints->count() - 1),
            'last_non_direct' => $this->lastNonDirect($touchpoints), 'linear' => array_fill(0, $touchpoints->count(), 1 / $touchpoints->count()),
            'position_based' => $this->position($touchpoints->count(), $model->configuration ?? []), 'time_decay' => $this->timeDecay($touchpoints, $model->configuration ?? []),
            default => abort(422, 'Unsupported attribution model.'),
        };
        $value = (float) ($conversion->value ?? 0); $rows = [];
        foreach ($touchpoints as $index => $touchpoint) {
            $weight = $weights[$index] ?? 0; $rows[] = ['channel' => $touchpoint['channel'] ?? 'unknown', 'campaign' => $touchpoint['campaign'] ?? null, 'credit' => round($value * $weight, 8), 'currency' => $conversion->currency, 'metadata' => ['weight' => $weight, 'touchpoint_index' => $index]];
        }
        return DB::transaction(function () use ($model, $conversion, $rows) {
            AttributionResult::where('attribution_model_id', $model->id)->where('conversion_event_id', $conversion->id)->delete();
            foreach ($rows as $row) $model->results()->create($row + ['conversion_event_id' => $conversion->id]);
            return ['model' => $model->fresh(), 'conversion_id' => $conversion->id, 'results' => $model->results()->where('conversion_event_id', $conversion->id)->get(), 'allocated_credit' => round((float) $conversion->value, 8)];
        });
    }

    private function single($touchpoints, int $index): array { return $touchpoints->map(fn ($_, $key) => $key === $index ? 1.0 : 0.0)->all(); }
    private function lastNonDirect($touchpoints): array { $index = $touchpoints->keys()->reverse()->first(fn ($key) => ($touchpoints[$key]['channel'] ?? null) !== 'direct'); return $this->single($touchpoints, $index ?? ($touchpoints->count() - 1)); }
    private function position(int $count, array $config): array { if ($count === 1) return [1.0]; $first = (float) ($config['first_weight'] ?? 0.4); $last = (float) ($config['last_weight'] ?? 0.4); $middle = max(0, 1 - $first - $last); if ($count === 2) return [$first + $middle / 2, $last + $middle / 2]; $each = $middle / ($count - 2); return array_merge([$first], array_fill(0, $count - 2, $each), [$last]); }
    private function timeDecay($touchpoints, array $config): array { $halfLife = max(1, (float) ($config['half_life_days'] ?? 7)); $last = $touchpoints->last()['occurred_at'] ?? now()->toIso8601String(); $lastTime = strtotime($last); $raw = $touchpoints->map(fn ($touchpoint) => pow(0.5, max(0, ($lastTime - strtotime($touchpoint['occurred_at'] ?? $last)) / 86400) / $halfLife))->all(); $total = array_sum($raw) ?: 1; return array_map(fn ($value) => $value / $total, $raw); }
}
