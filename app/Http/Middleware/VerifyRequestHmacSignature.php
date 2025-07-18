<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerifyRequestHmacSignature
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $sharedSecret = config('shopify-app.api_secret');

        $queryParams = $request->query();

        if (!isset($queryParams['signature'])) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }
        $signature = $queryParams['signature'];
        unset($queryParams['signature']);

        $paramStrings = [];
        foreach ($queryParams as $key => $value) {
            if (is_array($value)) {
                $value = implode(',', $value);
            }
            $paramStrings[] = $key . '=' . $value;
        }

        sort($paramStrings, SORT_STRING);
        $sortedParams = implode('', $paramStrings);

        $calculatedSignature = hash_hmac('sha256', $sortedParams, $sharedSecret);

        if (!hash_equals($signature, $calculatedSignature)) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
