<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.telebirr.webhook_secret');
        $provided = (string) $request->header('X-Telebirr-Signature');
        if ($secret === '' || $provided === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $provided)) {
            return response()->json(['error' => ['code' => 'invalid_webhook_signature', 'message' => 'Webhook signature is invalid.']], 401);
        }
        return $next($request);
    }
}
