<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'mock/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'message' => $e->getMessage(),
                        'errors' => $e->errors(),
                    ], $e->status);
                }

                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'message' => 'Unauthenticated.',
                        'errors' => [
                            'auth' => ['Unauthenticated.'],
                        ],
                    ], 401);
                }

                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException || $e instanceof \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
                    return response()->json([
                        'message' => $e->getMessage() ?: 'This action is unauthorized.',
                        'errors' => [
                            'authorization' => [$e->getMessage() ?: 'This action is unauthorized.'],
                        ],
                    ], 403);
                }

                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException || $e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->json([
                        'message' => 'Resource not found.',
                        'errors' => [
                            'resource' => ['The requested resource could not be found.'],
                        ],
                    ], 404);
                }

                if ($e instanceof HttpExceptionInterface) {
                    return response()->json([
                        'message' => $e->getMessage() ?: 'An error occurred.',
                        'errors' => [
                            'http' => [$e->getMessage() ?: 'An error occurred.'],
                        ],
                    ], $e->getStatusCode(), $e->getHeaders());
                }

                return response()->json([
                    'message' => app()->isProduction() ? 'Server error.' : $e->getMessage(),
                    'errors' => [
                        'server' => [app()->isProduction() ? 'Internal server error.' : $e->getMessage()],
                    ],
                ], 500);
            }
        });
    })->create();
