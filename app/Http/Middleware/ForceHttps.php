<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.force_https') && ! app()->environment('production')) {
            return $next($request);
        }

        if (! $request->secure() && ! $this->isLocalHost($request)) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $response = $next($request);

        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        return $response;
    }

    private function isLocalHost(Request $request): bool
    {
        $host = $request->getHost();

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }
}
