<?php

namespace App\Services\Quidkey;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CompleteRefundDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;
use Osiset\BasicShopifyAPI\ResponseAccess;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class IntegrationService extends ShopifyService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @throws Exception
     */
    public function refundApprove(Payment $payment): void
    {
        $result = $this->byPayment($payment)->payment()->api()->graph(
            'mutation refundSessionResolve( $id: ID! )
                       { refundSessionResolve(id: $id) 
                       { userErrors { field message } } }',
            ['id' => $payment->payment_id]
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }
    }

    /**
     * @throws Exception
     */
    public function refundReject(Payment $payment, string $reason): void
    {
        $result = $this->byPayment($payment)->payment()->api()->graph(
            'mutation refundSessionReject( $id: ID!, $reason: RefundSessionRejectionReasonInput! )
                       { refundSessionReject(id: $id, RefundSessionRejectionReasonInput: $reason) 
                       { userErrors { field message } } }',
            ['id' => $payment->payment_id, 'reason' => ['code' => 'PROCESSING_ERROR', 'merchantMessage' => $reason]]
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }
    }


    /**
     * @throws Exception
     */
    public function activate(Authenticatable $store): void
    {
        $result = $this->byStore($store)->payment()->api()
           ->graph(
               'mutation paymentsAppConfigure($externalHandle: String, $ready: Boolean!)
                   { paymentsAppConfigure(externalHandle: $externalHandle, ready: $ready) 
                   { userErrors { field message } paymentsAppConfiguration { ready } } }',
               ['externalHandle' => 'quidkey-checkout', 'ready' => true]
           );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }
    }

    /**
     * @throws Exception
     */
    public function customization(Authenticatable $store): void
    {
        $result = $this->byStore($store)->api()
           ->graph(
               'mutation paymentCustomizationCreate($paymentCustomization: PaymentCustomizationInput!)
                   { paymentCustomizationCreate(paymentCustomization: $paymentCustomization) 
                   { userErrors { field message } paymentCustomization { enabled } } }',
               ['paymentCustomization' =>
                    [
                        'enabled' => true,
                        'functionId' => $this->findFunction($store),
                        'title' => "Show payment method only in UK"
                    ]
               ]
           );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }
    }

    /**
     * @throws Exception
     */
    public function findFunction(Authenticatable $store): string
    {
        $result = $this->byStore($store)->api()
                       ->graph('{ shopifyFunctions (first: 100) 
                    {  nodes { app { title } apiType title id
                    } } }');

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        $functions = $result['body']->container['data']['shopifyFunctions']['nodes'];
        foreach ($functions as $function) {
            if ($function['title'] == 'Quidkey payment customisation') {
                return $function['id'];
            }
        }

        return '';
    }

    /**
     * @throws Exception
     */
    public function success(Payment $payment): string
    {
        $result = $this->byPayment($payment)->payment()->api()->graph(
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

    /**
     * @throws Exception
     */
    public function failed(string $message, Payment $payment): string
    {
        $result = $this->byPayment($payment)->payment()->api()->graph(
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

    /**
     * @throws Exception
     */
    public function orders(Authenticatable $shop, string $date): ResponseAccess
    {
        $result = $this->byStore($shop)->api()->graph(
            '{ orders (first: 100, query: "updated_at:>' . $date . '") 
                    {  nodes { 
                        createdAt 
                        lineItems (first: 100) { nodes { title currentQuantity originalUnitPrice } } 
                        totalPriceSet { shopMoney { amount currencyCode } } 
                        customer { id firstName lastName email } 
                        transactions { 
                            paymentDetails { ... on CardPaymentDetails { bin number company expirationMonth expirationYear } }
                        }
                    } } }'
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if (empty($result['body']['data']['orders']) || empty($result['body']['data']['orders']['nodes'])) {
            throw new Exception("Orders not found");
        }

        return $result['body']['data']['orders']['nodes'];
    }
}
