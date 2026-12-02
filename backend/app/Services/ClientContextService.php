<?php

namespace App\Services;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ClientContextService
{
    /** @return array{user: User, client_ids: \Illuminate\Support\Collection<int, int>, current_client_id: int|null} */
    public function resolve(Request $request): array
    {
        $user = $request->user();
        if (! $user || ! $user->isActive() || $user->isAdministrator() || ! $user->hasRole('customer')) {
            throw new HttpException(403, 'This account is not authorized for the client portal.');
        }

        $membershipRows = DB::table('client_memberships')
            ->where('user_id', $user->id)
            ->get(['client_id', 'status']);
        $membershipIds = DB::table('client_memberships')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereIn('client_id', Client::where('status', 'active')->select('id'))
            ->pluck('client_id')
            ->map(fn ($id) => (int) $id);
        $membershipClientIds = $membershipRows->pluck('client_id')->map(fn ($id) => (int) $id);
        $legacyIds = Client::where('user_id', $user->id)
            ->whereNotNull('membership_verified_at')
            ->where('status', 'active')
            // A membership row is authoritative, including suspended/revoked rows.
            // This prevents a legacy clients.user_id link from restoring access.
            ->whereNotIn('id', $membershipClientIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);
        $ids = $membershipIds->merge($legacyIds)->unique()->values();
        $requested = $request->integer('client_id');
        if ($requested && ! $ids->contains($requested)) {
            throw new HttpException(403, 'The selected client organization is not part of your active membership.');
        }

        return ['user' => $user, 'client_ids' => $requested ? collect([$requested]) : $ids, 'current_client_id' => $requested ?: $ids->first()];
    }
}
