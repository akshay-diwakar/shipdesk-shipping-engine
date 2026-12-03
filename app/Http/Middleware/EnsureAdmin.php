<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Handle an incoming request.
     * Design decision: Enforces strict role-based access control (RBAC) ensuring only administrators
     * can access administrative platform endpoints.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            return response()->json([
                'message' => 'Forbidden. Administrator access is required.',
                'errors' => [
                    'authorization' => ['Forbidden. Administrator access is required.'],
                ],
            ], 403);
        }

        return $next($request);
    }
}
