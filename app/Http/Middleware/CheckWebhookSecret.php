<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckWebhookSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = env('KASIR_WEBHOOK_SECRET');
        $headerSecret = $request->header('X-Webhook-Secret');

        if (!$secret || $secret !== $headerSecret) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized Webhook Access'
            ], 401);
        }

        return $next($request);
    }
}
