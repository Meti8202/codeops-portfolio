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
        $request->attributes->set('api_started_at', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // Only API requests belong in this channel.
        if (! $request->is('api/*')) {
            return;
        }

        $startedAt = $request->attributes->get('api_started_at');
        $duration = $startedAt !== null
            ? round((microtime(true) - $startedAt) * 1000, 2)
            : null;

        Log::channel('api')->info('api.request', [
            'request_id' => $request->attributes->get('request_id'),
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'user_id' => $request->user()?->id,
        ]);
    }
}
