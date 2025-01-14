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
    public function create(CreatePaymentDto $dto, string $domain): string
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
            ]
        );

        $dto->success_url_redirect = route('payment.success', ['id' => $payment->id]);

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
        $payment = Payment::find($id);

        if ($payment) {
            if ($payment->status == Payment::STATUS_COMPLETED) {
                $options = new Options();
                $options->setVersion('2024-10');
                $api = new BasicShopifyAPI($options);
                $api->setSession(new Session($payment->user()->name, $payment->user()->password));

                $result = $api->removeMiddleware('request:auth')
                              ->addMiddleware(new AuthRequest($api), 'request:auth')
                              ->graph(
                                  'mutation paymentSessionResolve(
                               $authentication: PaymentSessionThreeDSecureAuthentication,
                               $authorizationExpiresAt: DateTime,
                               $id: ID!, $networkTransactionId: String
                               )
                               { paymentSessionResolve(id: $id, networkTransactionId: $networkTransactionId) 
                               { userErrors { field message } paymentSession { nextAction } } }',
                                  ['id' => $payment->payment_id, 'networkTransactionId' => $payment->id]
                              );
                dd($result);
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
