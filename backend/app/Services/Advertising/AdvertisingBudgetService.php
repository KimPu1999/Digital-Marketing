<?php
namespace App\Services\Advertising;

use App\Models\AdvertisingAccount;
use App\Models\AdvertisingBudgetReservation;
use App\Models\MarketingCampaign;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdvertisingBudgetService
{
    public function reserve(AdvertisingAccount $account, MarketingCampaign $campaign, array $data, int $userId): AdvertisingBudgetReservation
    {
        return DB::transaction(function () use ($account, $campaign, $data, $userId): AdvertisingBudgetReservation {
            $existing = AdvertisingBudgetReservation::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) return $existing;
            $amount = (float) $data['amount'];
            if ($amount <= 0) throw new RuntimeException('Budget reservation must be greater than zero.');
            if (strtoupper($data['currency']) !== strtoupper($account->currency)) throw new RuntimeException('Reservation currency must match the advertising account currency.');
            $approved = (float) ($campaign->budget ?? 0);
            $reserved = (float) AdvertisingBudgetReservation::where('campaign_id', $campaign->id)->where('status', 'reserved')->sum('amount');
            if ($approved > 0 && $reserved + $amount > $approved) throw new RuntimeException('Reservation exceeds the internal campaign budget.');
            return AdvertisingBudgetReservation::create(['advertising_account_id' => $account->id, 'campaign_id' => $campaign->id, 'amount' => $amount, 'currency' => strtoupper($data['currency']), 'status' => 'reserved', 'idempotency_key' => $data['idempotency_key'], 'reason' => $data['reason'] ?? null, 'created_by' => $userId]);
        });
    }
}
