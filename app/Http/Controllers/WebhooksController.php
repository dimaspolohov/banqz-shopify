<?php

namespace App\Http\Controllers;

use App\Services\Quidkey\MailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhooksController extends Controller
{
    public function __construct(private readonly MailService $mailService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        Log::info('Compliance webhook received by topic: ' . print_r($request->json(), true));

        $this->mailService->send(json_encode($request->all()), $request->header('X-Shopify-Topic'));

        return response()->json();
    }
}
