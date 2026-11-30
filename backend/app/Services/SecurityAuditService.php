<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\SecurityLoginHistory;
use App\Models\SecuritySession;
use App\Models\User;
use Illuminate\Http\Request;

class SecurityAuditService
{
    public function login(Request $request, ?User $user, string $email, string $outcome, ?string $failureReason = null, array $metadata = []): void
    {
        SecurityLoginHistory::create([
            'user_id' => $user?->id,
            'email' => $email,
            'outcome' => $outcome,
            'failure_reason' => $failureReason,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);

        $this->event($request, 'login.'.$outcome, $outcome === 'success' ? 'info' : 'warning', $user, $metadata + ['email' => $email, 'failure_reason' => $failureReason]);
    }

    public function event(Request $request, string $type, string $severity = 'info', ?User $user = null, array $metadata = []): SecurityEvent
    {
        return SecurityEvent::create([
            'actor_id' => $request->user()?->id,
            'user_id' => $user?->id,
            'event_type' => $type,
            'severity' => $severity,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => $this->redact($metadata),
            'occurred_at' => now(),
        ]);
    }

    public function sessionStarted(Request $request, User $user): SecuritySession
    {
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $hash = hash('sha256', ($sessionId ?: 'sanctum-'.$user->id.'-'.request()->ip()).'|'.config('app.key'));

        return SecuritySession::updateOrCreate(['session_hash' => $hash], [
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_name' => $this->deviceName($request->userAgent()),
            'last_activity' => now(),
            'revoked_at' => null,
        ]);
    }

    public function revokeCurrentSession(Request $request): void
    {
        $session = $this->currentSession($request);
        $session?->update(['revoked_at' => now()]);
    }

    public function currentSession(Request $request): ?SecuritySession
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $hash = hash('sha256', ($sessionId ?: 'sanctum-'.$user->id.'-'.request()->ip()).'|'.config('app.key'));

        return SecuritySession::where('user_id', $user->id)->where('session_hash', $hash)->first();
    }

    public function redact(array $metadata): array
    {
        foreach (['password', 'password_confirmation', 'token', 'access_token', 'refresh_token', 'secret', 'code', 'recovery_codes'] as $key) {
            if (array_key_exists($key, $metadata)) {
                $metadata[$key] = '[REDACTED]';
            }
        }

        return $metadata;
    }

    private function deviceName(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'Unknown device';
        }
        if (str_contains($userAgent, 'Mobile')) {
            return 'Mobile browser';
        }
        if (str_contains($userAgent, 'Safari')) {
            return 'Safari browser';
        }
        if (str_contains($userAgent, 'Firefox')) {
            return 'Firefox browser';
        }
        if (str_contains($userAgent, 'Chrome')) {
            return 'Chrome browser';
        }

        return 'Web browser';
    }
}
