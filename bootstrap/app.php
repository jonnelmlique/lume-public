<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JWTAuthMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle authentication exceptions
        $exceptions->renderable(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'error' => $e->getMessage()
                ], 401);
            }
            return redirect()->route('login')->with('error', 'Please log in to continue.');
        });

        // Handle validation exceptions
        $exceptions->renderable(function (ValidationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed.',
                    'errors' => $e->errors()
                ], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        });

        // Handle model not found exceptions
        $exceptions->renderable(function (ModelNotFoundException $e, Request $request) {
            \Log::warning('Resource not found', [
                'model' => $e->getModel(),
                'ids' => $e->getIds(),
                'url' => $request->fullUrl(),
                'user_id' => $request->user()?->id
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found.',
                    'error' => 'The requested resource does not exist.'
                ], 404);
            }
            return back()->with('error', 'Resource not found.');
        });

        // Handle 404 not found exceptions
        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Endpoint not found.',
                    'error' => 'The requested endpoint does not exist.'
                ], 404);
            }
            return response()->view('errors.404', [], 404);
        });

        // Handle invalid argument exceptions
        $exceptions->renderable(function (\InvalidArgumentException $e, Request $request) {
            \Log::warning('Invalid argument', [
                'message' => $e->getMessage(),
                'url' => $request->fullUrl(),
                'user_id' => $request->user()?->id
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid input provided.',
                    'error' => $e->getMessage()
                ], 400);
            }
            return back()->with('error', $e->getMessage())->withInput();
        });

        // Handle general HTTP exceptions
        $exceptions->renderable(function (HttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'An error occurred.',
                    'error' => $e->getMessage()
                ], $e->getStatusCode());
            }
            return response()->view('errors.' . $e->getStatusCode(), ['exception' => $e], $e->getStatusCode());
        });

        // Log all exceptions
        $exceptions->reportable(function (\Throwable $e) {
            \Log::error('Application exception', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        });
    })->create();
