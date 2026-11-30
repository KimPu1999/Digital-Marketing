<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->hasPermission($permission)) {
            Log::warning('admin.permission_denied', ['user_id' => $request->user()?->id, 'permission' => $permission, 'route' => $request->route()?->uri(), 'method' => $request->method(), 'ip' => $request->ip()]);
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
