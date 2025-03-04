<?php

namespace App\Services\Quidkey;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CompleteRefundDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CreateRefundDto;
use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;
use Osiset\BasicShopifyAPI\ResponseAccess;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class PaymentService
{
    public function __construct()
    {
    }

    /**
     * @throws Exception
     */
    public function refund(CreateRefundDto $dto, string $domain): void
    {
        $shop = User::where('name', $domain)->first();

        if (!$shop) {
            throw new Exception("Shop not found");
        }

        try {
            $apiService = new ApiService($shop);
            $response = Http::withHeaders($apiService->getHeaders())
                            ->post($apiService->getApiUrl() . '/refund-session', $dto->toArray());
        } catch (Exception $e) {
            Log::error(print_r($e->getMessage(), true));
            throw new Exception("Failed to create refund.");
        }

        Log::info('Refund Quidkey response - ' . print_r($response->json(), true));

        if (!$response['success']) {
            Log::error(print_r($dto->toArray(), true));
            Log::error(print_r($response->json(), true));
            throw new Exception("Failed to create refund.");
        }

        Payment::updateOrCreate(
            [
                'payment_id' => $dto->gid
            ],
            [
                'user_id' => $shop->id,
                'status' => Payment::STATUS_REFUND_CREATED,
                'cancel_url' => '',
            ]
        );
    }

    /**
     * @throws Exception
     */
    public function create(CreatePaymentDto $dto, string $domain, string $cancelUrl): string
    {
        $shop = User::where('name', $domain)->first();

        if (!$shop) {
            throw new Exception("Shop not found");
        }

        $payment = Payment::updateOrCreate(
            [
                'payment_id' => $dto->gid
            ],
            [
                'user_id' => $shop->id,
                'status' => Payment::STATUS_PENDING,
                'cancel_url' => $cancelUrl,
            ]
        );

        $dto->success_url_redirect = route('payment.success', ['payment' => $payment->id]);
        $dto->fail_url_redirect = route('payment.success', ['payment' => $payment->id]);

        $apiService = new ApiService($shop);

        $response = Http::withHeaders($apiService->getHeaders())
            ->post($apiService->getApiUrl() . '/payment-requests', $dto->toArray());

        if (!$response['success']) {
            Log::error(print_r($dto->toArray(), true));
            Log::error(print_r($response->json(), true));
            throw new Exception("Failed to create payment.");
        }

        Log::info(print_r($response['data'], true));

        if (!empty($response['data']['payment_link'])) {
            $link = $response['data']['payment_link'];
        } else {
            $link = $response['data']['redirect_url'];
        }

        return $link;
    }

    public function complete(CompletePaymentDto $dto): void
    {
        $payment = Payment::where('payment_id', '=', $dto->id)->firstOrFail();

        if ($payment) {
            if ($dto->status == 'SUCCESS') {
                $payment->status = Payment::STATUS_COMPLETED;
            }

            if ($dto->status == 'FAILURE') {
                $payment->status = Payment::STATUS_FAILED;
            }

            $payment->save();
        }
    }

    /**
     * @throws Exception
     */
    #[NoReturn]
    public function import(ResponseAccess $orders, Authenticatable $shop): void
    {
        $apiService = new ApiService($shop);
        $response = Http::asJson()->withHeaders($apiService->getHeaders())
                        ->withBody(json_encode(['orders' => $orders->toArray()]), 'application/json')
                        ->post($apiService->getApiUrl() . '/shopify-orders/bulk');

        if (!$response['success']) {
            Log::error('Orders import error - ' . print_r($orders->toArray(), true));
            Log::error(print_r($response->json(), true));
            throw new Exception("Failed import orders.");
        }
    }
}
