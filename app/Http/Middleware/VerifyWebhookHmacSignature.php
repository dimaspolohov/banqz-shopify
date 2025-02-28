<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerifyWebhookHmacSignature
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (
            !$request->headers->has('X-Signature') ||
            !$request->headers->has('X-Timestamp') ||
            !$request->headers->has('X-Client-Id')
        ) {
            Log::alert('Webhook signature validation failed by empty headers');
            return response()->json(['error' => 'Headers not provided.'], 401);
        }

        $signature = $request->header('X-Signature');
        $timestamp = $request->header('X-Timestamp');
        $clientId = $request->header('X-Client-Id');

        $difference = time() - $timestamp;
        if ($difference / 60 > 5) {
            Log::alert('Webhook signature validation failed by timestamp - ' . $timestamp);
            return response()->json(['error' => 'Request is expired'], 401);
        }

        $shop = User::where('client_id', '=', $clientId)->first();
        if (is_null($shop)) {
            Log::alert('Webhook signature validation failed by client not found - ' . $clientId);
            return response()->json(['error' => 'Client not found.'], 401);
        }

        $secret = config('quidkey.api.secret');
        $sig = hash_hmac('sha256', $clientId . ':' . $timestamp . ':' . $request->getContent(), $secret);

        if ($sig !== $signature) {
            Log::alert(
                'Webhook signature validation failed by signatures mismatch - Isset:' .
                $signature . ', Generated:' . $sig
            );
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
