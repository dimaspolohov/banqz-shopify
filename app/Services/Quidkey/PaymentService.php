<?php

namespace App\Services\Quidkey;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * @throws Exception
     */
    public function create(CreatePaymentDto $dto, string $domain): string
    {
        $shop = User::where('name', $domain)->first();

        if (!$shop) {
            throw new Exception("Shop not found");
        }
        $apiService = new ApiService($shop);

        $response = Http::withHeaders($apiService->getHeaders())
            ->post($apiService->getApiUrl() . '/payment-requests', $dto->toArray());

        if (!$response['success']) {
            Log::error(print_r($dto->toArray(), true));
            Log::error(print_r($response->json(), true));
            throw new Exception("Failed to create payment.");
        }

        Log::info(print_r($response['data'], true));

        Payment::updateOrCreate(
            [
                'payment_id' => $dto->gid
            ],
            [
                'user_id' => $shop->id,
                'status' => Payment::STATUS_PENDING,
            ]
        );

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
            if ($dto->status == 'completed') {
                $payment->status = Payment::STATUS_COMPLETED;
            }

            if ($dto->status == 'failed') {
                $payment->status = Payment::STATUS_FAILED;
            }

            $payment->save();
        }
    }

    public function success(string $id): bool|string
    {
        $payment = Payment::where('payment_id', '=', $id)->firstOrFail();

        if ($payment) {
            if ($payment->status == Payment::STATUS_COMPLETED) {
                //$shop = Auth::user();
                //$shop->api()->graph(...);
                return 'Get redirect url from shopify';
            }
        }

        return false;
    }

    public function failed(string $id): bool|string
    {
        $payment = Payment::where('payment_id', '=', $id)->firstOrFail();

        if ($payment) {
            if ($payment->status == Payment::STATUS_FAILED) {
                return 'Get redirect url from shopify';
            }
        }

        return false;
    }
}
