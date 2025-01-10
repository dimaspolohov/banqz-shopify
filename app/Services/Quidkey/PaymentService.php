<?php

namespace App\Services\Quidkey;

use App\Models\Payment;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class PaymentService
{
    /**
     * @throws Exception
     */
    public function create(CreatePaymentDto $dto, ApiService $apiService): string
    {
        $response = Http::withHeaders($apiService->getHeaders())
            ->post($apiService->getApiUrl() . '/payment-requests', $dto->toArray());

        if (!$response['success']) {
            throw new Exception("Failed to create payment.");
        }

        Payment::updateOrCreate(
            [
                'payment_id' => $dto->gid
            ],
            [
                'user_id' => Auth::id(),
                'status' => Payment::STATUS_PENDING,
            ]
        );

        return $response['data']['redirect_url'];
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
