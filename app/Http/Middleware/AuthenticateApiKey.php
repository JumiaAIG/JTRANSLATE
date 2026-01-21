<?php

namespace App\Http\Middleware;

use App\Models\ProjectApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $this->extractApiKey($request);

        if (! $apiKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'API key is required. Provide it via Authorization: Bearer <key> header or X-Api-Key header.',
            ], 401);
        }

        $projectApiKey = ProjectApiKey::findByKey($apiKey);

        if (! $projectApiKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired API key.',
            ], 401);
        }

        // Check if the key belongs to the requested project
        $projectId = $request->route('project');
        if ($projectId && $projectApiKey->project_id != $projectId) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'This API key does not have access to the requested project.',
            ], 403);
        }

        // Update last used timestamp
        $projectApiKey->touchLastUsed();

        // Store the API key model on the request for later use
        $request->attributes->set('api_key', $projectApiKey);
        $request->attributes->set('project_id', $projectApiKey->project_id);

        return $next($request);
    }

    /**
     * Extract API key from the request
     */
    private function extractApiKey(Request $request): ?string
    {
        // Try Bearer token first
        $bearerToken = $request->bearerToken();
        if ($bearerToken) {
            return $bearerToken;
        }

        // Try X-Api-Key header
        $xApiKey = $request->header('X-Api-Key');
        if ($xApiKey) {
            return $xApiKey;
        }

        // Try query parameter (not recommended, but supported for convenience)
        $queryKey = $request->query('api_key');
        if ($queryKey) {
            return $queryKey;
        }

        return null;
    }
}
