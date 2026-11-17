<?php

use App\Http\Middleware\AccountSecurity;
use App\Http\Middleware\EffectiveImpersonatedUser;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReadOnlyImpersonation;
use App\Http\Middleware\RequestAudit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\ResponseFactory;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            RequestAudit::class,
            AccountSecurity::class,
            ReadOnlyImpersonation::class,
            EffectiveImpersonatedUser::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function ($response, $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $response;
            }

            $status = $response->getStatusCode();
            if (! in_array($status, [403, 404, 413, 419, 422, 429, 500, 503], true)) {
                return $response;
            }

            $copy = __('http-errors.'.$status, [], 'id');
            $reference = $status >= 500
                ? $request->attributes->get('request_id', (string) Str::uuid())
                : null;

            if ($reference) {
                Log::warning('HTTP error response', [
                    'request_id' => $reference,
                    'status' => $status,
                    'exception_type' => $exception::class,
                ]);
            }

            $props = [...$copy, 'status' => $status, 'reference' => $reference];
            $headers = array_intersect_key($response->headers->all(), array_flip(['retry-after', 'cache-control']));

            if (! $request->header('X-Inertia')) {
                return response()->view('http-error', $props, $status, $headers);
            }

            // Error rendering must work when shared page data cannot be loaded.
            $inertia = clone app(ResponseFactory::class);
            $inertia->flushShared();
            $error = $inertia->render('Error', $props)->toResponse($request);
            $error->headers->add($headers);

            return $error->setStatusCode($status);
        });
    })->create();
