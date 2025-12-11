<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperatorRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        }

        // Allow admin and inspector (operator) roles
        $allowedRoles = ['admin', 'inspector'];
        
        if (!in_array($user->role->value, $allowedRoles)) {
            return response()->json([
                'message' => 'Access denied. Operator or Admin role required.',
            ], 403);
        }

        return $next($request);
    }
}
