<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureLogistique;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetFilialeContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->prepend(ForceHttps::class);

        $middleware->web(append: [
            EnsureUserIsActive::class,
            ForcePasswordChange::class,
            SetFilialeContext::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(prepend: [
            AuthenticateApiToken::class,
            'throttle:api',
        ]);

        $middleware->alias([
            'role' => CheckRole::class,
            'logistique' => EnsureLogistique::class,
            'api.token' => AuthenticateApiToken::class,
        ]);

        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return back()->with('error', 'La page a expiré. Veuillez réessayer.');
            }

            $pagesPersonnalisees = [403, 404, 429];
            if (! config('app.debug')) {
                $pagesPersonnalisees[] = 500;
                $pagesPersonnalisees[] = 503;
            }

            if (! in_array($status, $pagesPersonnalisees, true) || $request->expectsJson()) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
