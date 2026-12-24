<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = (string) config('security.api_token');

        if ($configured === '') {
            if (app()->environment('local', 'testing')) {
                return $next($request);
            }

            return response()->json([
                'message' => 'API non configurée : SECURITY_API_TOKEN manquant.',
            ], 503);
        }

        $provided = $request->bearerToken()
            ?? $request->header('X-Api-Token')
            ?? $request->query('api_token');

        if (! is_string($provided) || ! hash_equals($configured, $provided)) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        return $next($request);
    }
}
