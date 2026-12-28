<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResponseTime
{
     public function handle(Request $request, Closure $next): Response
     {
          $start = microtime(true);

          $response = $next($request);

          $milliseconds = (microtime(true) - $start) * 1000;

          $response->headers->set(
               'X-Response-Time',
               round($milliseconds, 2) . 'ms'
          );

          return $response;
     }
}
