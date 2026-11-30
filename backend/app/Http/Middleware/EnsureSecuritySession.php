<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSecuritySession
{
    public function __construct(private readonly SecurityAuditService $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $session = $this->audit->currentSession($request);
        if ($session?->revoked_at) {
            abort(401, 'This session has been revoked. Please sign in again.');
        }
        if ($session) {
            $session->update(['last_activity' => now()]);
        }

        return $next($request);
    }
}
