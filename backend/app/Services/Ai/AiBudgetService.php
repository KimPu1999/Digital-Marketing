<?php

namespace App\Services\Ai;

use App\Models\AiBudgetLimit;
use App\Models\AiUsageRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use RuntimeException;

final class AiBudgetService
{
    public function assertWithinBudget(User $user, ?int $clientId, float $estimatedCost, string $currency = 'USD'): void
    {
        $periodStart = Carbon::now()->startOfMonth();
        $scopes = [
            ['scope_type' => 'global', 'scope_id' => null],
            ['scope_type' => 'user', 'scope_id' => $user->id],
        ];
        if ($clientId) {
            $scopes[] = ['scope_type' => 'client', 'scope_id' => $clientId];
        }

        foreach ($scopes as $scope) {
            $limit = AiBudgetLimit::query()->where($scope)->where('period', 'monthly')->where('currency', $currency)->where('is_enabled', true)->first();
            if (! $limit || ! $limit->hard_limit) {
                continue;
            }
            $spent = (float) AiUsageRecord::query()->where($scope['scope_type'] === 'global' ? [] : [$scope['scope_type'].'_id' => $scope['scope_id']])->where('currency', $currency)->where('created_at', '>=', $periodStart)->sum('estimated_cost');
            if (($spent + $estimatedCost) > (float) $limit->limit_amount) {
                throw new RuntimeException('The configured AI spending limit has been reached.');
            }
        }
    }
}
