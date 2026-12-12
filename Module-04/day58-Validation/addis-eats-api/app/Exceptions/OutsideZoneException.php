<?php

use App\Exceptions\OutsideZoneException;
use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
     ->withRouting(
          web: __DIR__ . '/../routes/web.php',
          api: __DIR__ . '/../routes/api.php',
          commands: __DIR__ . '/../routes/console.php',
          health: '/up',
     )
     ->withMiddleware(function (Middleware $middleware) {
          //
     })
     ->withExceptions(function (Exceptions $exceptions) {
          $exceptions->render(function (ValidationException $e, Request $request) {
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

          $exceptions->render(function (ModelNotFoundException $e, Request $request) {
               if (! $request->is('api/*')) {
                    return null;
               }

               return ApiResponse::error(
                    'not_found',
                    'The requested resource does not exist.',
                    404
               );
          });

          $exceptions->render(function (NotFoundHttpException $e, Request $request) {
               if (! $request->is('api/*')) {
                    return null;
               }

               return ApiResponse::error(
                    'route_not_found',
                    'The requested route does not exist.',
                    404
               );
          });

          $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
               if (! $request->is('api/*')) {
                    return null;
               }

               return ApiResponse::error(
                    'method_not_allowed',
                    'The HTTP method is not allowed for this route.',
                    405
               );
          });

          $exceptions->render(function (OutsideZoneException $e, Request $request) {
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

          $exceptions->render(function (Throwable $e, Request $request) {
               if (! $request->is('api/*')) {
                    return null;
               }

               $ref = Str::random(8);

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
     })->create();
