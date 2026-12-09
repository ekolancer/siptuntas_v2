<?php

use App\Http\Middleware\AccountSecurity;
use App\Http\Middleware\ConfigureAuthentication;
use App\Http\Middleware\EffectiveImpersonatedUser;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReadOnlyImpersonation;
use App\Http\Middleware\RequestAudit;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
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
        $middleware->prependToPriorityList(EncryptCookies::class, ConfigureAuthentication::class);

        $middleware->web(prepend: [ConfigureAuthentication::class], append: [
            RequestAudit::class,
            \App\Http\Middleware\VerifyLoginTurnstile::class,
            AccountSecurity::class,
            ReadOnlyImpersonation::class,
            EffectiveImpersonatedUser::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            $message = 'Sesi login tidak tersedia atau sudah berakhir. Silakan masuk kembali.';
            if ($request->expectsJson() || $request->is('api/*')) {
                if ($request->hasSession()) {
                    $request->session()->flash('status', $message);
                }

                return response()->json(['message' => $message], 401);
            }

            return redirect()->guest(route('login'))->with('status', $message);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function ($response, $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $response;
            }

            $status = $response->getStatusCode();
            if ($status === 429 && $request->routeIs('login.store')) {
                return $response;
            }
            if ($status === 419 && ($exception instanceof TokenMismatchException || $exception->getPrevious() instanceof TokenMismatchException)) {
                if (! $request->user()) {
                    return redirect()->route('login')->with('status', 'Sesi halaman sudah berakhir. Silakan masuk kembali. Permintaan sebelumnya tidak diproses.');
                }

                $message = 'Sesi halaman sudah berakhir. Muat ulang halaman sebelum mencoba lagi. Permintaan sebelumnya tidak diproses.';

                return back()->with('warning', $message)->withErrors(['session' => $message]);
            }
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
