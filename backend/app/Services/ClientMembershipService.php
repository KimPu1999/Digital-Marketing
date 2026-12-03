<?php

namespace App\Services;

use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ClientMembershipService
{
    public const ACTIVE = 'active';
    public const PENDING = 'pending';
    public const SUSPENDED = 'suspended';
    public const REVOKED = 'revoked';

    /** @return Collection<int, int> */
    public function activeClientIds(User $user): Collection
    {
        $membershipRows = DB::table('client_memberships')
            ->where('user_id', $user->id)
            ->get(['client_id', 'status']);
        $membershipClientIds = $membershipRows->pluck('client_id')->map(fn ($id) => (int) $id);

        $active = DB::table('client_memberships')
            ->where('user_id', $user->id)
            ->where('status', self::ACTIVE)
            ->whereIn('client_id', Client::where('status', 'active')->select('id'))
            ->pluck('client_id')
            ->map(fn ($id) => (int) $id);

        // Preserve the pre-membership client portal contract only when there is
        // no membership row for that client. A suspended/revoked row wins.
        $legacy = Client::where('user_id', $user->id)
            ->whereNotNull('membership_verified_at')
            ->where('status', 'active')
            ->whereNotIn('id', $membershipClientIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        return $active->merge($legacy)->unique()->values();
    }

    /** @return array<string, mixed> */
    public function summary(User $user, ?Collection $activeIds = null): array
    {
        $rows = DB::table('client_memberships')
            ->where('user_id', $user->id)
            ->select(['client_id', 'status'])
            ->get();
        $activeIds ??= $this->activeClientIds($user);
        $counts = collect([self::ACTIVE, self::PENDING, self::SUSPENDED, self::REVOKED])
            ->mapWithKeys(fn (string $status): array => [$status => $rows->where('status', $status)->count()])
            ->all();
        $hasLegacy = Client::where('user_id', $user->id)
            ->whereNotNull('membership_verified_at')
            ->where('status', 'active')
            ->whereNotIn('id', $rows->pluck('client_id')->all())
            ->exists();
        if ($hasLegacy) {
            $counts[self::ACTIVE]++;
        }

        $state = $activeIds->isNotEmpty() ? self::ACTIVE : ($rows->pluck('status')->first() ?? 'missing');
        $emailVerified = $user->hasVerifiedEmail();
        $reasonCode = match (true) {
            ! $user->isActive() => 'ACCOUNT_RESTRICTED',
            $state === self::PENDING => 'MEMBERSHIP_PENDING',
            $state === self::SUSPENDED => 'MEMBERSHIP_SUSPENDED',
            $state === self::REVOKED => 'MEMBERSHIP_REVOKED',
            $state !== self::ACTIVE => 'MEMBERSHIP_MISSING',
            ! $emailVerified => 'ACCOUNT_RESTRICTED',
            default => 'ELIGIBLE',
        };
        $reason = match ($reasonCode) {
            'MEMBERSHIP_PENDING' => 'Your client membership is pending agency activation.',
            'MEMBERSHIP_SUSPENDED' => 'Your client membership is suspended. Contact your agency administrator.',
            'MEMBERSHIP_REVOKED' => 'Your client membership was revoked. Contact your agency administrator.',
            'ACCOUNT_RESTRICTED' => 'Your account must be active and verified before support access is available.',
            'ELIGIBLE' => null,
            default => 'An agency administrator must activate your client membership before you can create a support ticket.',
        };

        return [
            'has_membership' => $activeIds->isNotEmpty(),
            'client_count' => $activeIds->count(),
            'email_verified' => $emailVerified,
            'status' => $state,
            'counts' => $counts,
            'can_create_tickets' => $reasonCode === 'ELIGIBLE',
            'eligibility_reason_code' => $reasonCode,
            'eligibility_reason' => $reason,
        ];
    }

    public function canCreateTicket(User $user, int $clientId): bool
    {
        return $this->activeClientIds($user)->contains($clientId) && $user->hasVerifiedEmail();
    }
}
