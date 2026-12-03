<?php

namespace App\Services;

use App\Models\User;
use App\Models\Client;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ClientContextService
{
    public function __construct(private readonly ClientMembershipService $memberships) {}

    /** @return array{user: User, client_ids: \Illuminate\Support\Collection<int, int>, current_client_id: int|null} */
    public function resolve(Request $request): array
    {
        $user = $request->user();
        if (! $user || ! $user->isActive() || $user->isAdministrator() || ! $user->hasRole('customer')) {
            throw new HttpException(403, 'This account is not authorized for the client portal.');
        }

        $ids = $this->memberships->activeClientIds($user);
        $requested = $request->integer('client_id');
        if ($requested && ! $ids->contains($requested)) {
            throw new HttpException(403, 'The selected client organization is not part of your active membership.');
        }

        return [
            'user' => $user,
            'client_ids' => $requested ? collect([$requested]) : $ids,
            'current_client_id' => $requested ?: $ids->first(),
            'membership' => $this->memberships->summary($user, $ids),
        ];
    }

    /** @return array<int, array{id:int, identifier:string, full_name:string, status:string}> */
    public function organizations(array $context): array
    {
        return Client::query()->whereIn('id', $context['client_ids'])
            ->get(['id', 'identifier', 'full_name', 'status'])
            ->map(fn (Client $client): array => [
                'id' => $client->id,
                'identifier' => $client->identifier,
                'full_name' => $client->full_name,
                'status' => $client->status,
            ])->values()->all();
    }
}
