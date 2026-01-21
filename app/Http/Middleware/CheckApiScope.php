<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckApiScope
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$scopes  Required scopes (at least one must be present)
     */
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        $apiKey = $request->attributes->get('api_key');

        if (! $apiKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'API key not authenticated.',
            ], 401);
        }

        // Check if the API key has any of the required scopes
        $hasScope = false;
        foreach ($scopes as $scope) {
            if ($apiKey->hasScope($scope)) {
                $hasScope = true;
                break;
            }
        }

        if (! $hasScope) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'This API key does not have the required permissions. Required scopes: ' . implode(' or ', $scopes),
            ], 403);
        }

        return $next($request);
    }
}
