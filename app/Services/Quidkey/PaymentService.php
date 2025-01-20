<?php

namespace App\Services\Quidkey;

use App\Http\Middleware\AuthRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Osiset\BasicShopifyAPI\BasicShopifyAPI;
use Osiset\BasicShopifyAPI\Options;
use Osiset\BasicShopifyAPI\Session;

class PaymentService
{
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
    public function success(Payment $payment): string
    {
        $shopify = new ShopifyService($payment);
        $result = $shopify->api()->graph(
            'mutation paymentSessionResolve( $id: ID!, $networkTransactionId: String )
                       { paymentSessionResolve(id: $id, networkTransactionId: $networkTransactionId) 
                       { userErrors { field message } paymentSession { nextAction 
                       { action context { ... on PaymentSessionActionsRedirect { redirectUrl } } } } } }',
            ['id' => $payment->payment_id, 'networkTransactionId' => strval($payment->id)]
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if (empty($result['body']['data']['paymentSessionResolve']['paymentSession'])) {
            throw new Exception('Payment session not received, please back to shop and try again.');
        }

        $paymentSession = $result['body']['data']['paymentSessionResolve']['paymentSession'];

        if (empty($paymentSession['nextAction']['context']['redirectUrl'])) {
            throw new Exception('Success URL not received, please back to shop and try again.');
        }

        return $paymentSession['nextAction']['context']['redirectUrl'];
    }

    public function failed(string $message, Payment $payment): string
    {
        $shopify = new ShopifyService($payment);
        $result = $shopify->api()->graph(
            'mutation paymentSessionReject( $id: ID!, $reason: PaymentSessionRejectionReasonInput! )
                       { paymentSessionReject(id: $id, reason: $reason) 
                       { userErrors { field message } paymentSession { nextAction 
                       { action context { ... on PaymentSessionActionsRedirect { redirectUrl } } } } } }',
            [
              'id' => $payment->payment_id,
              'reason' => ['code' => 'PROCESSING_ERROR', 'merchantMessage' => $message]
            ]
        );
        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if (empty($result['body']['data']['paymentSessionReject']['paymentSession'])) {
            throw new Exception('Payment session not received, please back to shop and try again.');
        }

        $paymentSession = $result['body']['data']['paymentSessionReject']['paymentSession'];

        if (empty($paymentSession['nextAction']['context']['redirectUrl'])) {
            throw new Exception('Success URL not received, please back to shop and try again.');
        }

        return $paymentSession['nextAction']['context']['redirectUrl'];
    }
}
