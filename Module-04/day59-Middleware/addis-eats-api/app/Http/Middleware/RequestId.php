<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestId
{
     public function handle(Request $request, Closure $next): Response
     {
          $incomingId = $request->header('X-Request-Id');

          $id = is_string($incomingId)
               && preg_match('/^[A-Za-z0-9._-]{1,100}$/', $incomingId)
               ? $incomingId
               : (string) Str::uuid();

          $request->headers->set('X-Request-Id', $id);
          $request->attributes->set('request_id', $id);

          Log::withContext([
               'request_id' => $id,
          ]);

          $response = $next($request);

          $response->headers->set('X-Request-Id', $id);

          return $response;
     }
}
