<?php

use App\Exceptions\OutsideZoneException;
use App\Exceptions\DomainConflictException;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\LogApiRequest;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\ResponseTime;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(RequestId::class);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        $middleware->api(
            prepend: [
                ForceJsonResponse::class,
            ],
            append: [
                ResponseTime::class,
                LogApiRequest::class,
                SecurityHeaders::class,
                'throttle:global',
            ]
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Validation errors
        $exceptions->render(function (
            ValidationException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'validation_failed',
                'The given data was invalid.',
                422,
                $e->errors()
            );
        });

        // Rate limiting errors
        $exceptions->render(function (
            ThrottleRequestsException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'rate_limited',
                'Too many requests. Please try again later.',
                429,
                [
                    'retry_after' => $e->getHeaders()['Retry-After'] ?? null,
                ]
            );
        });

        // Unauthenticated requests
        $exceptions->render(function (
            AuthenticationException $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'unauthenticated',
                'Authentication is required to access this resource.',
                401
            );
        });

        // Authorization denials
        $exceptions->render(function (
            AuthorizationException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->status() ?? 403;

            return ApiResponse::error(
                $status === 404 ? 'not_found' : 'forbidden',
                $status === 404
                    ? 'The requested resource does not exist.'
                    : 'You are not allowed to perform this action.',
                $status
            );
        });

        // Missing database models
        $exceptions->render(function (
            ModelNotFoundException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'not_found',
                'The requested resource does not exist.',
                404
            );
        });

        // Missing routes
        $exceptions->render(function (
            NotFoundHttpException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'route_not_found',
                'The requested route does not exist.',
                404
            );
        });

        // Invalid HTTP methods
        $exceptions->render(function (
            MethodNotAllowedHttpException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'method_not_allowed',
                'The HTTP method is not allowed for this route.',
                405
            );
        });

        $exceptions->render(function (DomainConflictException $e, Request $request) {
            if (! $request->is('api/*')) return null;
            return response()->json(['error' => ['code' => $e->errorCode, 'message' => $e->getMessage()]], 409);
        });

        // Orders outside the delivery zone
        $exceptions->render(function (
            OutsideZoneException $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'outside_delivery_zone',
                $e->getMessage(),
                422,
                ['area' => $e->area]
            );
        });

        // Other HTTP errors
        $exceptions->render(function (
            HttpExceptionInterface $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error(
                'http_error',
                'The request could not be completed.',
                $e->getStatusCode()
            );
        });

        // Unexpected errors — always last
        $exceptions->render(function (
            Throwable $e,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            $ref = $request->attributes->get('request_id')
                ?? Str::random(8);

            Log::error($e->getMessage(), [
                'ref' => $ref,
                'exception' => $e,
            ]);

            return ApiResponse::error(
                'server_error',
                'Something went wrong.',
                500,
                ['ref' => $ref]
            );
        });
    })
    ->create();
