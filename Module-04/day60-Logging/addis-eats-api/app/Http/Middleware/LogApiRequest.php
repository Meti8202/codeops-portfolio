<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequest
{
     public function handle(Request $request, Closure $next): Response
     {
          $request->attributes->set(
               'api_started_at',
               microtime(true)
          );

          return $next($request);
     }

     public function terminate(Request $request, Response $response): void
     {
          $startedAt = $request->attributes->get('api_started_at');

          $duration = $startedAt !== null
               ? round((microtime(true) - $startedAt) * 1000, 2)
               : null;

          Log::channel('api')->info('api.request', [
               'request_id' => $request->header('X-Request-Id'),
               'method' => $request->method(),
               'path' => $request->path(),
               'status' => $response->getStatusCode(),
               'user_id' => $request->user()?->id,
               'duration_ms' => $duration,
          ]);
     }
}
