<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class MobileAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'area' => ['sometimes', 'in:admin,customer'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);
        $user = User::query()->where('email', Str::lower(trim($data['email'])))->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'The provided credentials are incorrect.');
        abort_unless($user->isActive(), 403, 'This account is inactive.');

        $area = $data['area'] ?? 'customer';
        if ($area === 'admin') {
            abort_unless($user->isAdministrator(), 403, 'This account is not authorized for administrator access.');
            abort_unless($user->hasVerifiedEmail(), 403, 'Verify your administrator email address before signing in.');
        } else {
            abort_if($user->isAdministrator(), 403, 'This is an administrator account. Sign in through the administrator area.');
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', ['mobile']);

        return response()->json([
            'data' => new UserResource($user->fresh()->load('roles.permissions')),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function me(Request $request)
    {
        $this->ensureMobileToken($request);

        return response()->json(['data' => new UserResource($request->user()->load('roles.permissions'))]);
    }

    public function logout(Request $request)
    {
        $this->ensureMobileToken($request);

        $token = $request->bearerToken() ? PersonalAccessToken::findToken($request->bearerToken()) : null;
        $token ??= $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            // Stateful Sanctum requests may not expose a current token object;
            // revoke mobile sessions for this identity in that case.
            $request->user()->tokens()->where('name', '!=', 'web')->delete();
        }

        return response()->json(['data' => null, 'message' => 'Signed out.']);
    }

    public function workspaces(Request $request)
    {
        $this->ensureMobileToken($request);

        $user = $request->user();
        $query = Client::query()->select(['id', 'identifier', 'full_name', 'status', 'user_id']);
        if (! $user->hasPermission('platform.tenants.view') && ! $user->hasPermission('marketing.view_all')) {
            $ids = ClientMembership::query()->where('user_id', $user->id)->whereIn('status', ['active', 'verified'])->pluck('client_id');
            $query->where(function ($builder) use ($ids, $user): void {
                $builder->whereIn('id', $ids->all())->orWhere('user_id', $user->id);
            });
        }

        return response()->json(['data' => $query->orderBy('full_name')->get()->map(fn (Client $client): array => [
            'id' => $client->id,
            'identifier' => $client->identifier,
            'name' => $client->full_name,
            'status' => $client->status,
        ])]);
    }

    public function config()
    {
        return response()->json(['data' => [
            'environment' => app()->environment(),
            'api_version' => 'mobile-v1',
            'app_version' => config('app.version', env('APP_VERSION')),
        ]]);
    }

    private function ensureMobileToken(Request $request): void
    {
        $token = $request->bearerToken()
            ? PersonalAccessToken::findToken($request->bearerToken())
            : null;

        abort_unless(
            $token instanceof PersonalAccessToken
                && $request->user()
                && $token->tokenable_type === $request->user()::class
                && (int) $token->tokenable_id === (int) $request->user()->getKey(),
            401,
            'A mobile bearer token is required.'
        );
    }
}
